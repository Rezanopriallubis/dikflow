/**
 * LOA MANAGER – Diklinko Journals Publisher (TARBIYAH)
 * SETUP:
 * 1. Buat Google Sheet baru > Extensions > Apps Script. Tempel file ini (Code.gs) dan buat file HTML bernama "Index" (isi Index lama dari Apps Script, JANGAN diganti dengan index.html GitHub).
 * 2. Jalankan fungsi setup() sekali (izinkan akses).
 * 3. Jalankan setup() lagi: kunci pengaturan otomatis muncul di Project Settings > Script properties. Ganti nilainya:
 *    ADMIN_PASSWORD = password login (wajib diganti)    ADMIN_EMAIL = email admin, boleh beberapa dipisah koma (opsional)
 *    TPL_INVOICE / TPL_KWITANSI / TPL_LOA = ID Google Docs template
 *    FOLDER_INVOICE / FOLDER_KWITANSI / FOLDER_LOA = ID folder Drive tiap jenis PDF (kosong/belum diisi = pakai FOLDER_ID)
 *    LOGO_URL = alamat gambar logo (sudah terisi logo Diklinko)
 *    JOURNAL_CODE = inisial jurnal untuk nomor dokumen (INV/TRB-2026/10/268)
 *    FOLDER_ID = folder umum cadangan    SENDER_NAME, REPLY_TO = identitas pengirim email
 *    DUE_DAYS = batas bayar invoice (hari)    DEFAULT_APC = nominal APC otomatis (angka saja)
 *    VERIFY_URL = alamat halaman verifikasi di domain sendiri (GitHub Pages), contoh https://verifikasi.diklinko.id/
 *                 Kosong/belum diisi = QR dan tombol email tetap mengarah ke URL /exec Apps Script (sistem lama).
 *    Opsional: pakai {{RECEIPT_NO}} di template kwitansi untuk nomor kwitansi (KWT/TRB-2026/10/268).
 * 4. (Setup() otomatis mengisi 7 data dummy bila sheet kosong.)
 * 5. Deploy > New deployment > Web app > Execute as: Me, Who has access: Anyone.
 *    Satu URL/exec untuk semuanya: menu Verifikasi LOA (publik) dan Login (admin).
 *    Setelah mengubah kode, buat deployment versi baru (Manage deployments > Edit > New version) agar URL tetap sama.
 * 6. Halaman di GitHub Pages (index.html) memanggil URL /exec ini lewat fetch:
 *    GET  ?fn=api_verify&loa=...  (publik)      POST {fn, args}  (semua fungsi api_*, admin memakai email + password)
 */
var SHEET = 'Naskah', JURNAL = 'TARBIYAH';
var STATUS = ['Masuk', 'Diterima', 'Invoice', 'Lunas', 'LOA', 'Terbit'];
var COLS = ['id', 'judul', 'status', 'corr_nama', 'corr_email', 'corr_afiliasi', 'penulis_lain', 'tgl_masuk', 'tgl_revisi', 'tgl_diterima', 'jumlah', 'invoice_no', 'tgl_invoice', 'tgl_jatuh_tempo', 'tgl_bayar', 'metode', 'nama_rekening', 'loa_no', 'tgl_loa', 'volume', 'nomor', 'bulan', 'tahun', 'url_terbit', 'tgl_terbit', 'url_invoice', 'url_kwitansi', 'url_loa', 'catatan', 'kwitansi_no'];
/** Isian per tahap. Penulis tambahan dan catatan opsional; lainnya wajib. */
var SF = { Masuk: ['id', 'judul', 'corr_nama', 'corr_email', 'corr_afiliasi', 'penulis_lain', 'tgl_masuk', 'catatan'], Diterima: ['tgl_diterima'],
  Invoice: ['jumlah', 'tgl_invoice', 'tgl_jatuh_tempo'], Lunas: ['tgl_bayar', 'metode', 'nama_rekening'], LOA: ['volume', 'nomor', 'bulan', 'tahun', 'tgl_loa'], Terbit: ['url_terbit', 'tgl_terbit'] };
var OPT = ['penulis_lain', 'catatan'];
var BLN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
var PAY = ['Bank Transfer', 'QRIS', 'Gopay', 'Pembayaran Manual'], WHO = 'admin';
var LOGO = 'https://diklinko.id/wp-content/uploads/2026/09/diklinko-icon-3d-trans.png';
var logo = () => /^https?:\/\//.test(P('LOGO_URL') || '') ? P('LOGO_URL') : LOGO;
var P = k => PropertiesService.getScriptProperties().getProperty(k);

function setup() {
  var ss = SpreadsheetApp.getActive(), s = ss.getSheetByName(SHEET) || ss.insertSheet(SHEET);
  s.getRange(1, 1, s.getMaxRows(), COLS.length).setNumberFormat('@');
  s.getRange(1, 1, 1, COLS.length).setValues([COLS]).setFontWeight('bold');
  s.setFrozenRows(1);
  setupProperties();
  logSheet();
  if (s.getLastRow() < 2) seed();
}
/** Membuat kunci pengaturan yang belum ada (tidak menimpa nilai yang sudah Anda isi). */
function setupProperties() {
  var pr = PropertiesService.getScriptProperties(), have = pr.getKeys(), d = {
    ADMIN_PASSWORD: 'ganti-password-ini', ADMIN_EMAIL: 'opsional: email admin', JOURNAL_CODE: 'TRB', LOGO_URL: LOGO, TPL_INVOICE: 'ISI_ID_TEMPLATE', TPL_KWITANSI: 'ISI_ID_TEMPLATE', TPL_LOA: 'ISI_ID_TEMPLATE',
    FOLDER_INVOICE: 'ISI_ID_FOLDER', FOLDER_KWITANSI: 'ISI_ID_FOLDER', FOLDER_LOA: 'ISI_ID_FOLDER', FOLDER_ID: 'ISI_ID_FOLDER',
    SENDER_NAME: 'Diklinko Journals Publisher', REPLY_TO: 'mail@diklinko.id', DUE_DAYS: '14', DEFAULT_APC: 'Isi angka saja',
    VERIFY_URL: 'opsional: https://verifikasi.domain.id/'
  }, add = {};
  Object.keys(d).forEach(k => { if (have.indexOf(k) < 0) add[k] = d[k]; });
  pr.setProperties(add);
}
/** Data dummy (email @example.com agar aman diuji). Hapus barisnya di Sheet bila sudah tidak perlu. */
function seed() {
  var y = new Date().getFullYear(), pr = PropertiesService.getScriptProperties();
  var A = 'Universitas Contoh', B = 'UIN Contoh', base = { penulis_lain: '', jumlah: '350000', volume: '1', nomor: '2', bulan: 'Desember', tahun: String(y) };
  var D = [
    ['Efektivitas Model Problem Based Learning terhadap Hasil Belajar Siswa SD', 'Terbit', 'Aulia Rahma', A, 'Dewi Sartika | ' + B, 40],
    ['Peran Guru PAI dalam Pembentukan Karakter Peserta Didik di Era Digital', 'LOA', 'Budi Santoso', B, '', 30],
    ['Implementasi Kurikulum Merdeka pada Pembelajaran Bahasa Indonesia SMP', 'Lunas', 'Citra Lestari', A, 'Rudi Hartono | ' + A + '\nSiti Aminah | ' + B, 22],
    ['Pengaruh Media Audiovisual terhadap Motivasi Belajar Matematika', 'Invoice', 'Doni Prasetyo', B, '', 15],
    ['Analisis Kompetensi Pedagogik Guru Madrasah Ibtidaiyah', 'Diterima', 'Eka Putri', A, 'Fajar Nugroho | ' + A, 9],
    ['Strategi Literasi Digital dalam Pembelajaran Berbasis Proyek', 'Masuk', 'Farhan Hakim', B, '', 5],
    ['Manajemen Kelas Inklusif pada Sekolah Dasar', 'Masuk', 'Gita Permata', A, '', 1]
  ];
    D.forEach((r, i) => {
    var st = r[1], k = STATUS.indexOf(st), o = Object.assign({}, base, {
      id: String(260 + i * 3), judul: r[0], status: st, corr_nama: r[2], corr_afiliasi: r[3],
      corr_email: 'author' + (i + 1) + '@example.com', penulis_lain: r[4], tgl_masuk: plus(-r[5]), catatan: 'Data dummy'
    });
    if (k >= 1) o.tgl_diterima = plus(-r[5] + 6);
    if (k >= 2) { o.tgl_invoice = plus(-r[5] + 7); o.invoice_no = docNo('INV', o, o.tgl_invoice); o.tgl_jatuh_tempo = plus(-r[5] + 21); }
    if (k >= 3) { o.tgl_bayar = plus(-r[5] + 9); o.kwitansi_no = docNo('KWT', o, o.tgl_bayar); o.metode = 'Bank Transfer'; o.nama_rekening = o.corr_nama; }
    if (k >= 4) { o.tgl_loa = plus(-r[5] + 11); o.loa_no = docNo('LOA', o, o.tgl_loa); }
    if (k >= 5) { o.url_terbit = 'https://jurnal.diklinko.id/index.php/tarbiyah'; o.tgl_terbit = plus(-2); }
    put(o);
  });
}

/* ---------- Util ---------- */
var sh = () => SpreadsheetApp.getActive().getSheetByName(SHEET);
var today = () => Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd');
var plus = d => Utilities.formatDate(new Date(Date.now() + d * 864e5), 'Asia/Jakarta', 'yyyy-MM-dd');
var tgl = s => { if (!s) return ''; var p = s.split('-'); return +p[2] + ' ' + BLN[+p[1] - 1] + ' ' + p[0]; };
var rp = n => 'Rp' + String(n || '').replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
var esc = s => String(s || '').replace(/[&<>"]/g, c => '&#' + c.charCodeAt(0) + ';');
/** Alamat dasar halaman verifikasi: VERIFY_URL (domain sendiri) bila diisi, jika tidak URL /exec Apps Script. */
var vbase = () => /^https?:\/\//.test(P('VERIFY_URL') || '') ? P('VERIFY_URL').trim() : ScriptApp.getService().getUrl();
var vurl = o => vbase() + '?loa=' + encodeURIComponent(o.loa_no);
var qrUrl = (o, s) => 'https://api.qrserver.com/v1/create-qr-code/?size=' + s + 'x' + s + '&data=' + encodeURIComponent(vurl(o));
function lock(f) { var l = LockService.getScriptLock(); l.waitLock(20000); try { return f(); } finally { l.releaseLock(); } }

function rows() {
  var v = sh().getDataRange().getValues(); v.shift();
  return v.filter(r => r[0] !== '').map(r => { var o = {}; COLS.forEach((c, i) => o[c] = String(r[i] === undefined ? '' : r[i])); if (o.status === 'Revisi') o.status = 'Masuk'; return o; });
}
function put(o) {
  var s = sh(), v = s.getRange(1, 1, s.getLastRow(), 1).getValues(), r = 0;
  for (var i = 1; i < v.length; i++) if (String(v[i][0]) === o.id) { r = i + 1; break; }
  if (!r) r = s.getLastRow() + 1;
  s.getRange(r, 1, 1, COLS.length).setNumberFormat('@').setValues([COLS.map(c => o[c] || '')]);
}
/** Format: INV|LOA/{JOURNAL_CODE}-{tahun}/{bulan}/{idNaskah}, contoh INV/TRB-2026/10/268 */
function docNo(p, o, d) {
  var x = (d || today()).split('-');
  return p + '/' + (P('JOURNAL_CODE') || 'TRB') + '-' + x[0] + '/' + x[1] + '/' + o.id;
}
function auth(k) {
  var c = CacheService.getScriptCache(), n = +(c.get('fail') || 0), pw = P('ADMIN_PASSWORD'), u = {};
  var em = (P('ADMIN_EMAIL') || '').toLowerCase().split(',').map(x => x.trim()).filter(x => x.indexOf('@') > 0);
  try { u = JSON.parse(k); } catch (x) {}
  if (n >= 10) throw new Error('Terlalu banyak percobaan. Coba lagi dalam 10 menit.');
  if (!pw || pw === 'ganti-password-ini') throw new Error('Ganti ADMIN_PASSWORD di Project Settings > Script properties.');
  if (u.p !== pw || (em.length && em.indexOf(String(u.e || '').trim().toLowerCase()) < 0)) { c.put('fail', n + 1, 600); throw new Error('Email atau password salah.'); }
  WHO = u.e || 'admin';
}
function authors(o) {
  return [{ n: o.corr_nama, a: o.corr_afiliasi }].concat((o.penulis_lain || '').split('\n').filter(x => x.trim()).map(l => { var p = l.split('|'); return { n: p[0].trim(), a: (p[1] || '').trim() }; }));
}

/* ---------- API Admin ---------- */
/** Sheet 'Log': riwayat setiap tindakan (status, PDF, email) per naskah. */
function logSheet() {
  var ss = SpreadsheetApp.getActive(), s = ss.getSheetByName('Log');
  if (!s) {
    s = ss.insertSheet('Log'); s.getRange(1, 1, s.getMaxRows(), 5).setNumberFormat('@');
    s.getRange(1, 1, 1, 5).setValues([['waktu', 'id', 'aksi', 'detail', 'oleh']]).setFontWeight('bold'); s.setFrozenRows(1);
  }
  return s;
}
function log(id, aksi, detail) {
  var s = logSheet();
  s.getRange(s.getLastRow() + 1, 1, 1, 5).setValues([[Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd HH:mm:ss'), String(id), aksi, detail || '', WHO]]);
}
function api_log(k, id) {
  auth(k);
  var v = logSheet().getDataRange().getValues(); v.shift();
  return v.filter(r => String(r[1]) === String(id)).reverse().map(r => r.map(String));
}

function api_list(k) { auth(k); return { cols: COLS, status: STATUS, rows: rows(), cfg: { sf: SF, today: today(), due: plus(+P('DUE_DAYS') || 14), pay: PAY, apc: String(P('DEFAULT_APC') || '').replace(/\D/g, '') } }; }

function api_del(k, id) {
  auth(k);
  return lock(() => {
    var s = sh(), v = s.getRange(1, 1, s.getLastRow(), 1).getValues();
    for (var i = v.length - 1; i > 0; i--) if (String(v[i][0]) === String(id)) { log(id, 'Naskah dihapus', ''); s.deleteRow(i + 1); return 'Naskah ' + id + ' dihapus'; }
    throw new Error('Naskah tidak ditemukan.');
  });
}

/** Simpan form satu tahap: memajukan status (bila tahap baru), membuat nomor surat + PDF bila perlu. */
function api_stage(k, id, st, d, send, nw) {
  auth(k);
  return lock(() => {
    var f = SF[st], ix = STATUS.indexOf(st); id = String(id || '').trim();
    if (!f) throw new Error('Tahap tidak valid.');
    var o = rows().find(r => r.id === id);
    if (st === 'Masuk') {
      if (!/^\d+$/.test(id)) throw new Error('ID naskah harus berupa angka (sesuai ID di OJS).');
      if (nw && o) throw new Error('ID naskah ' + id + ' sudah ada.');
      o = o || { id: id, status: 'Masuk' };
    }
    if (!o) throw new Error('Naskah tidak ditemukan.');
    var cu = STATUS.indexOf(o.status);
    if (ix > cu + 1) throw new Error('Tahap harus berurutan.');
    f.forEach(c => { if (c !== 'id' && d[c] !== undefined) o[c] = String(d[c]).trim(); });
    f.forEach(c => { if (OPT.indexOf(c) < 0 && !o[c]) throw new Error('Lengkapi kolom: ' + c); });
    if (st === 'Lunas' && PAY.indexOf(o.metode) < 0) throw new Error('Pilih sumber pembayaran dari daftar yang tersedia.');
    var X = { Invoice: ['TPL_INVOICE', 'INVOICE', 'url_invoice'], Lunas: ['TPL_KWITANSI', 'KWITANSI', 'url_kwitansi'], LOA: ['TPL_LOA', 'LOA', 'url_loa'] }[st], file = null;
    if (st === 'Invoice') o.invoice_no = o.invoice_no || docNo('INV', o, o.tgl_invoice);
    if (st === 'Lunas') { if (!o.invoice_no) throw new Error('Invoice belum dibuat.'); o.kwitansi_no = o.kwitansi_no || docNo('KWT', o, o.tgl_bayar); }
    if (st === 'LOA') o.loa_no = o.loa_no || docNo('LOA', o, o.tgl_loa);
    if (X) { file = pdf(o, X[0], X[1]); o[X[2]] = file.getUrl(); }
    if (ix > cu) o.status = st;
    put(o);
    var no = { Invoice: o.invoice_no, Lunas: o.kwitansi_no, LOA: o.loa_no }[st], msg = 'Tahap ' + st + ' tersimpan' + (no ? ' · No. ' + no : '') + (file ? ' · PDF di Drive' : '');
    log(id, nw ? 'Naskah dibuat' : ix > cu ? 'Status → ' + st : 'Data tahap ' + st + ' diubah', no || '');
    if (file) log(id, 'PDF ' + X[1] + ' dibuat', no + ' · ' + file.getUrl());
    if (send && file) {
      try { mail(o, st, file); log(id, 'Email ' + X[1] + ' terkirim', o.corr_email + ' · ' + no); msg += ' · email terkirim'; }
      catch (x) { log(id, 'Email ' + X[1] + ' GAGAL', x.message); msg += ' · email GAGAL: ' + x.message; }
    }
    return msg;
  });
}
/** Mundur satu tahap. Data, nomor surat, dan PDF tetap tersimpan. */
function api_back(k, id) {
  auth(k);
  return lock(() => {
    var o = rows().find(r => r.id === String(id)), i = o && STATUS.indexOf(o.status);
    if (!o) throw new Error('Naskah tidak ditemukan.');
    if (i < 1) throw new Error('Naskah sudah di tahap pertama.');
    o.status = STATUS[i - 1]; put(o); log(o.id, 'Status dimundurkan', STATUS[i] + ' → ' + o.status); return 'Status dikembalikan ke ' + o.status;
  });
}

/* ---------- PDF dari template Docs ---------- */
function pdf(o, tk, label) {
  var fid = P({ INVOICE: 'FOLDER_INVOICE', KWITANSI: 'FOLDER_KWITANSI', LOA: 'FOLDER_LOA' }[label]);
  if (!/^[\w-]{20,}$/.test(fid || '')) fid = P('FOLDER_ID');
  var folder = DriveApp.getFolderById(fid), name = label + '_' + o.id + '_' + String({ INVOICE: o.invoice_no, KWITANSI: o.kwitansi_no, LOA: o.loa_no }[label]).replace(/[\/\\]/g, '-');
  var copy = DriveApp.getFileById(P(tk)).makeCopy(name, folder), d = DocumentApp.openById(copy.getId()), m = map(o, label);
  var b = d.getBody(), r = b.findText('\\{\\{QR_CODE\\}\\}');
  if (r) {
    var p = r.getElement().getParent().asParagraph(); p.clear();
    p.insertInlineImage(0, UrlFetchApp.fetch(qrUrl(o, 240)).getBlob()).setWidth(85).setHeight(85);
  }
  [b, d.getHeader(), d.getFooter()].filter(Boolean).forEach(s => { for (var k in m) s.replaceText('\\{\\{' + k + '\\}\\}', m[k]); });
  d.saveAndClose();
  var out = folder.createFile(copy.getAs('application/pdf').setName(name + '.pdf'));
  copy.setTrashed(true); return out;
}
function map(o, label) {
  var A = authors(o);
  return {
    MANUSCRIPT_ID: o.id, RECEIPT_NO: o.kwitansi_no, KWITANSI_NO: o.kwitansi_no, MANUSCRIPT_TITLE: o.judul, TITLE: o.judul, CORR_AUTHOR: o.corr_nama, CORR_EMAIL: o.corr_email,
    CORR_AFFILIATION: o.corr_afiliasi, INVOICE_NO: o.invoice_no, AMOUNT: rp(o.jumlah), TOTAL_AMOUNT: rp(o.jumlah),
    DUE_DATE: tgl(o.tgl_jatuh_tempo), PAYMENT_DATE: tgl(o.tgl_bayar), PAYMENT_METHOD: o.metode, PAYMENT_ACCOUNT_NAME: o.nama_rekening,
    LOA_NO: o.loa_no, VOLUME: o.volume, ISSUE: o.nomor, MONTH: o.bulan, YEAR: o.tahun,
    ALL_AUTHORS: A.map(x => x.n).join(', '),
    AUTHORS_LIST: A.map((x, i) => (i + 1) + '. ' + x.n + (x.a ? ' (' + x.a + ')' : '')).join('\n'),
    DATE: tgl(label === 'LOA' ? o.tgl_loa : o.tgl_invoice)
  };
}

/* ---------- Email HTML ---------- */
function mail(o, st, f) {
  var br = '#01A29A', gd = '#D5B271', ink = '#0a2b2c';
  var D = {
    Invoice: { s: 'Invoice APC', h: 'Invoice Biaya Publikasi', p: 'Naskah Anda telah kami terima. Berikut tagihan biaya publikasi (Article Processing Charge). Dokumen invoice terlampir dalam format PDF.',
      r: [['Nomor invoice', o.invoice_no], ['Jumlah', rp(o.jumlah)], ['Batas pembayaran', tgl(o.tgl_jatuh_tempo)]], n: 'Mohon cantumkan ID naskah pada referensi pembayaran.' },
    Lunas: { s: 'Kwitansi Pembayaran', h: 'Pembayaran Diterima', p: 'Terima kasih. Pembayaran biaya publikasi Anda telah kami terima dan dinyatakan lunas. Kwitansi terlampir dalam format PDF.',
      r: [['Nomor kwitansi', o.kwitansi_no], ['Tanggal bayar', tgl(o.tgl_bayar)], ['Sumber pembayaran', o.metode]], n: 'Simpan kwitansi ini sebagai bukti pembayaran Anda.' },
    LOA: { s: 'Letter of Acceptance', h: 'Selamat, Naskah Anda Diterima', p: 'Naskah Anda dinyatakan diterima untuk dipublikasikan. Letter of Acceptance (LOA) terlampir dalam format PDF.',
      r: [['Nomor LOA', o.loa_no], ['Edisi', 'Vol. ' + o.volume + ' No. ' + o.nomor + ', ' + o.bulan + ' ' + o.tahun]], b: 'Verifikasi LOA', u: vurl(o),
      n: 'Keaslian LOA dapat diperiksa kapan saja oleh pihak mana pun melalui tombol di atas.' }
  }[st];
  if (!D) return;
  var rows = [['ID naskah', o.id], ['Judul', o.judul]].concat(D.r).map(x =>
    '<tr><td style="padding:7px 0;width:36%;vertical-align:top;color:#64748b;font-size:13px">' + x[0] + '</td><td style="padding:7px 0;vertical-align:top;color:#0f172a;font-size:14px;font-weight:600">' + esc(x[1]) + '</td></tr>').join('');
  var T = 'role="presentation" width="100%" cellpadding="0" cellspacing="0"';
  var h = '<!doctype html><html><body style="margin:0;padding:0;background:#eef2f3">' +
    '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' + D.h + ' · ' + esc(o.judul) + '</div>' +
    '<table ' + T + ' style="background:#eef2f3;padding:24px 12px"><tr><td align="center">' +
    '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;font-family:\'Segoe UI\',Arial,sans-serif">' +
    '<tr><td align="center" style="background:' + ink + ';padding:30px 20px 24px;border-bottom:4px solid ' + gd + '">' +
    '<img src="' + logo() + '" width="64" height="64" alt="Diklinko" style="display:block;margin:0 auto 12px">' +
    '<div style="color:#ffffff;font-size:18px;font-weight:700">Diklinko Journals Publisher</div>' +
    '<div style="color:' + gd + ';font-size:12px;margin-top:4px">TARBIYAH: Jurnal Ilmu Pendidikan dan Pengajaran</div></td></tr>' +
    '<tr><td style="padding:34px 36px 10px">' +
    '<h1 style="margin:0 0 18px;font-size:24px;line-height:1.25;color:' + ink + ';text-align:center">' + D.h + '</h1>' +
    '<p style="margin:0 0 8px;color:#334155;font-size:15px;line-height:1.65">Yth. <b>' + esc(o.corr_nama) + '</b>,</p>' +
    '<p style="margin:0 0 22px;color:#334155;font-size:15px;line-height:1.65">' + D.p + '</p>' +
    '<table ' + T + ' style="background:#f3fafa;border-left:4px solid ' + br + '"><tr><td style="padding:10px 18px"><table ' + T + '>' + rows + '</table></td></tr></table>' +
    (D.u ? '<div style="text-align:center;padding:30px 0 4px"><a href="' + D.u + '" style="display:inline-block;background:' + br + ';color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 34px;border-radius:9px">' + D.b + '</a></div>' : '') +
    '<p style="margin:' + (D.u ? '14' : '22') + 'px 0 0;color:#64748b;font-size:13px;line-height:1.6;text-align:center">' + D.n + '</p>' +
    '<p style="margin:22px 0 0;padding:12px 14px;background:#fbf6ea;border-radius:8px;color:#6b5a2e;font-size:13px;text-align:center">Lampiran: ' + esc(f.getName()) + '</p>' +
    '<p style="margin:26px 0 0;color:#334155;font-size:14px;line-height:1.6">Salam hormat,<br><b>Tim Redaksi TARBIYAH</b><br>Diklinko Journals Publisher</p></td></tr>' +
    '<tr><td style="padding:22px 36px 26px"><table ' + T + ' style="border-top:1px solid #e2e8f0"><tr><td align="center" style="padding-top:16px;color:#94a3b8;font-size:12px;line-height:1.6">' +
    'Jl. Melanton Siregar, Pematangsiantar, Sumatera Utara, Indonesia<br>' +
    '<a href="https://diklinko.id" style="color:' + br + ';text-decoration:none">diklinko.id</a> · ' + esc(P('REPLY_TO') || 'mail@diklinko.id') + ' · +62 813-7097-0677' +
    (D.u ? '<br><span style="font-size:11px">Tombol tidak berfungsi? Salin tautan ini: ' + esc(D.u) + '</span>' : '') +
    '</td></tr></table></td></tr></table></td></tr></table></body></html>';
  GmailApp.sendEmail(o.corr_email, D.s + ' – ' + o.id, D.p + (D.u ? '\n\n' + D.b + ': ' + D.u : ''),
    { htmlBody: h, attachments: [f.getBlob()], name: P('SENDER_NAME') || 'Diklinko Journals Publisher', replyTo: P('REPLY_TO') || 'mail@diklinko.id' });
}

/* ---------- Halaman web (versi Apps Script, tetap dipertahankan untuk QR/link lama) ---------- */
function doGet(e) {
  var p = (e && e.parameter) || {};
  /* Panggilan dari halaman GitHub: verifikasi publik lewat GET (tanpa password). */
  if (p.fn === 'api_verify') return run('api_verify', [p.loa]);
  var t = HtmlService.createTemplateFromFile('Index');
  t.loa = JSON.stringify(p.loa || '').replace(/</g, '\\u003c');
  t.logoUrl = logo();
  return t.evaluate().setFaviconUrl(t.logoUrl).setTitle('Dikflow – Powered by Diklinko').addMetaTag('viewport', 'width=device-width,initial-scale=1');
}

/* ---------- Endpoint JSON untuk halaman GitHub ---------- */
function json(o) { return ContentService.createTextOutput(JSON.stringify(o)).setMimeType(ContentService.MimeType.JSON); }
/** Hanya fungsi pada daftar ini yang bisa dipanggil dari luar. Fungsi admin tetap dijaga auth() di dalamnya. */
function run(fn, args) {
  var FN = { api_verify: api_verify, api_list: api_list, api_stage: api_stage, api_back: api_back, api_del: api_del, api_log: api_log };
  try {
    if (!FN.hasOwnProperty(fn)) throw new Error('Fungsi tidak dikenal.');
    return json({ ok: true, data: FN[fn].apply(null, args || []) });
  } catch (x) { return json({ ok: false, error: String(x.message || x) }); }
}
/** Admin: semua panggilan masuk lewat POST (password tidak muncul di URL). Body: {"fn":"api_list","args":["{\"e\":..,\"p\":..}"]} */
function doPost(e) {
  try {
    var b = JSON.parse(e.postData.contents);
    return run(b.fn, b.args);
  } catch (x) { return json({ ok: false, error: 'Permintaan tidak valid.' }); }
}

/** Publik: hanya data minimal, email disamarkan. */
function api_verify(l) {
  var o = rows().find(r => r.loa_no === String(l).trim() && STATUS.indexOf(r.status) >= STATUS.indexOf('LOA'));
  if (!o) return null;
  var pub = o.status === 'Terbit' && /^https?:\/\//.test(o.url_terbit);
  return {
    loa_no: o.loa_no, judul: o.judul, penulis: authors(o).map(x => x.n + (x.a ? ' (' + x.a + ')' : '')),
    corr_nama: o.corr_nama, corr_aff: o.corr_afiliasi, email: o.corr_email.replace(/^(.{2}).*(@.*)$/, '$1***$2'),
    jurnal: 'TARBIYAH: Jurnal Ilmu Pendidikan dan Pengajaran, Vol. ' + o.volume + ' No. ' + o.nomor + ', ' + o.bulan + ' ' + o.tahun,
    tgl: tgl(o.tgl_loa), status: pub ? 'Terbit' : 'Diterima', url: pub ? o.url_terbit : '', qr: qrUrl(o, 200)
  };
}