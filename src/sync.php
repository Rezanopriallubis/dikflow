<?php
declare(strict_types=1);

/**
 * Sinkronisasi naskah diterima dari OJS ke Dikflow (OJS hanya dibaca).
 * Dipanggil dari: tombol "Sinkronkan", pembukaan dashboard, dan cron.
 */
function sync_run(string $source = 'manual'): array
{
    $state = row('SELECT * FROM sync_state WHERE id = 1');
    $now = now();

    // Kunci agar dua sinkronisasi tidak berjalan bersamaan
    $locked = q('UPDATE sync_state SET locked_until = ? WHERE id = 1 AND (locked_until IS NULL OR locked_until < ?)',
        [date('Y-m-d H:i:s', time() + 120), $now])->rowCount();
    if ($locked !== 1) return ['ok' => false, 'new' => 0, 'message' => 'Sinkronisasi lain sedang berjalan.'];

    $new = 0;
    $lastId = (int)$state['last_decision_id'];
    try {
        do {
            $batch = ojs_accept_decisions($lastId, 200);
            foreach ($batch as $d) {
                $lastId = max($lastId, (int)$d['edit_decision_id']);
                $sid = (int)$d['submission_id'];
                if (val('SELECT id FROM manuscripts WHERE ojs_submission_id = ?', [$sid])) continue; // 1 naskah = 1 baris
                $sub = ojs_submission($sid);
                if (!$sub) continue;
                $jr = ojs_journal($sub['context_id']);
                if (!$jr) continue;

                $jid = val('SELECT id FROM journals WHERE ojs_context_id = ?', [$jr['context_id']]);
                if (!$jid) {
                    $prefix = 'LOA-' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $jr['path']));
                    q('INSERT INTO journals (ojs_context_id, name, issn, loa_prefix) VALUES (?,?,?,?)',
                        [$jr['context_id'], $jr['name'], $jr['issn'] ?: null, substr($prefix, 0, 30)]);
                    $jid = last_id();
                } else {
                    q('UPDATE journals SET name = ?, issn = ? WHERE id = ?', [$jr['name'], $jr['issn'] ?: null, $jid]);
                }

                $accepted = $d['date_decided'] ?: $now;
                q('INSERT INTO manuscripts (ojs_submission_id, journal_id, title, authors_json, corr_name, corr_email, accepted_at, ojs_decision_id, status, synced_at)
                   VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [$sid, $jid, $sub['title'], json_encode($sub['authors'], JSON_UNESCAPED_UNICODE), $sub['corr_name'], $sub['corr_email'],
                     $accepted, (int)$d['edit_decision_id'], 'diterima', $now]);
                $new++;
            }
            q('UPDATE sync_state SET last_decision_id = ? WHERE id = 1', [$lastId]);
        } while (count($batch) === 200);

        $msg = $new > 0 ? "$new naskah baru." : 'Tidak ada naskah baru.';
        q('UPDATE sync_state SET last_synced_at = ?, last_message = ?, locked_until = NULL WHERE id = 1', [now(), $msg . " ($source)"]);
        return ['ok' => true, 'new' => $new, 'message' => $msg];
    } catch (Throwable $e) {
        q('UPDATE sync_state SET locked_until = NULL, last_message = ? WHERE id = 1', ['Gagal: ' . substr($e->getMessage(), 0, 200)]);
        return ['ok' => false, 'new' => $new, 'message' => 'Gagal membaca OJS: ' . $e->getMessage()];
    }
}

function sync_is_stale(): bool
{
    $t = val('SELECT last_synced_at FROM sync_state WHERE id = 1');
    if (!$t) return true;
    return (time() - strtotime((string)$t)) > ((int)cfg('sync.interval_minutes', 15)) * 60;
}
