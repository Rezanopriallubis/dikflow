<?php
declare(strict_types=1);

/**
 * ADAPTER OJS 3.5 (HANYA SELECT).
 * Semua query ke OJS ada di file ini. Jika skema OJS berubah, cukup perbaiki di sini.
 */
function ojs_t(string $table): string { return '`' . str_replace('`', '', (string)cfg('ojs_db.prefix', '')) . $table . '`'; }

function ojs_accept_decisions(int $afterId, int $limit = 200): array
{
    $codes = array_map('intval', (array)cfg('ojs.accept_decisions', [1, 17]));
    if (!$codes) return [];
    $in = implode(',', $codes);
    $limit = max(1, min(500, $limit));
    $sql = 'SELECT edit_decision_id, submission_id, stage_id, decision, date_decided FROM ' . ojs_t('edit_decisions')
         . " WHERE edit_decision_id > ? AND decision IN ($in) ORDER BY edit_decision_id ASC LIMIT $limit";
    $st = ojs_db()->prepare($sql);
    $st->execute([$afterId]);
    return $st->fetchAll();
}

function ojs_pick_locale(array $items, ?string $prefLocale): string
{
    // $items: [['locale'=>..,'value'=>..], ...]
    foreach ($items as $i) if (($i['locale'] ?? '') === $prefLocale && trim((string)$i['value']) !== '') return trim((string)$i['value']);
    foreach ($items as $i) if (trim((string)$i['value']) !== '') return trim((string)$i['value']);
    return '';
}

function ojs_submission(int $submissionId): ?array
{
    $o = ojs_db();
    $st = $o->prepare('SELECT submission_id, context_id, current_publication_id, locale FROM ' . ojs_t('submissions') . ' WHERE submission_id = ?');
    $st->execute([$submissionId]);
    $s = $st->fetch();
    if (!$s || !$s['current_publication_id']) return null;
    $pubId = (int)$s['current_publication_id'];
    $loc = $s['locale'] ?: null;

    // Judul
    $st = $o->prepare('SELECT locale, setting_value AS value FROM ' . ojs_t('publication_settings') . " WHERE publication_id = ? AND setting_name = 'title'");
    $st->execute([$pubId]);
    $title = strip_tags(ojs_pick_locale($st->fetchAll(), $loc));

    // Penulis
    $st = $o->prepare('SELECT author_id, email FROM ' . ojs_t('authors') . ' WHERE publication_id = ? ORDER BY seq ASC, author_id ASC');
    $st->execute([$pubId]);
    $authorRows = $st->fetchAll();

    $names = [];
    if ($authorRows) {
        $ids = array_map(fn($a) => (int)$a['author_id'], $authorRows);
        $in = implode(',', $ids);
        $set = $o->query('SELECT author_id, setting_name, locale, setting_value FROM ' . ojs_t('author_settings')
            . " WHERE author_id IN ($in) AND setting_name IN ('givenName','familyName')")->fetchAll();
        $tmp = [];
        foreach ($set as $r) $tmp[(int)$r['author_id']][$r['setting_name']][] = ['locale' => $r['locale'], 'value' => $r['setting_value']];
        foreach ($ids as $id) {
            $given = ojs_pick_locale($tmp[$id]['givenName'] ?? [], $loc);
            $family = ojs_pick_locale($tmp[$id]['familyName'] ?? [], $loc);
            $names[$id] = trim($given . ' ' . $family);
        }
    }
    $authors = [];
    foreach ($authorRows as $a) $authors[] = ['name' => $names[(int)$a['author_id']] ?? '', 'email' => (string)$a['email'], 'id' => (int)$a['author_id']];

    // Korespondensi (primary contact), cadangan: penulis pertama
    $st = $o->prepare('SELECT primary_contact_id FROM ' . ojs_t('publications') . ' WHERE publication_id = ?');
    $st->execute([$pubId]);
    $pcId = (int)($st->fetchColumn() ?: 0);
    $corr = null;
    foreach ($authors as $a) if ($a['id'] === $pcId) $corr = $a;
    if (!$corr && $authors) $corr = $authors[0];

    return [
        'submission_id' => (int)$s['submission_id'],
        'context_id'    => (int)$s['context_id'],
        'title'         => $title !== '' ? $title : '(Tanpa judul)',
        'authors'       => array_map(fn($a) => ['name' => $a['name'], 'email' => $a['email']], $authors),
        'corr_name'     => $corr['name'] ?? '',
        'corr_email'    => $corr['email'] ?? '',
    ];
}

function ojs_journal(int $contextId): ?array
{
    $o = ojs_db();
    $st = $o->prepare('SELECT journal_id, path, primary_locale FROM ' . ojs_t('journals') . ' WHERE journal_id = ?');
    $st->execute([$contextId]);
    $j = $st->fetch();
    if (!$j) return null;
    $st = $o->prepare('SELECT setting_name, locale, setting_value AS value FROM ' . ojs_t('journal_settings')
        . " WHERE journal_id = ? AND setting_name IN ('name','onlineIssn','printIssn')");
    $st->execute([$contextId]);
    $by = [];
    foreach ($st->fetchAll() as $r) $by[$r['setting_name']][] = ['locale' => $r['locale'], 'value' => $r['value']];
    $name = ojs_pick_locale($by['name'] ?? [], $j['primary_locale']);
    $issn = ojs_pick_locale($by['onlineIssn'] ?? [], null) ?: ojs_pick_locale($by['printIssn'] ?? [], null);
    return ['context_id' => (int)$j['journal_id'], 'name' => $name !== '' ? $name : $j['path'], 'issn' => $issn, 'path' => $j['path']];
}

// Untuk halaman diagnostik "Cek OJS"
function ojs_decision_summary(): array
{
    $o = ojs_db();
    return [
        'counts' => $o->query('SELECT decision, COUNT(*) AS jumlah FROM ' . ojs_t('edit_decisions') . ' GROUP BY decision ORDER BY decision')->fetchAll(),
        'latest' => $o->query('SELECT edit_decision_id, submission_id, stage_id, decision, date_decided FROM ' . ojs_t('edit_decisions') . ' ORDER BY edit_decision_id DESC LIMIT 15')->fetchAll(),
    ];
}
