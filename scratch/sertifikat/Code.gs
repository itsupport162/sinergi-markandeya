const TEMPLATE_URL = 'TEMPEL_LINK_GOOGLE_SLIDES';
const ACARA = 'Pelatihan Penulisan Proposal Penelitian dan Pengabdian kepada Masyarakat Hibah DIKTI bagi Dosen Universitas Markandeya';
const NAMA = 'Nama Lengkap';
const EMAIL = 'Alamat Email';

function pasang() {
  const template = SlidesApp.openByUrl(TEMPLATE_URL);
  if (template.getSlides().length !== 1 || Math.abs(template.getPageWidth() / template.getPageHeight() - 842.25 / 595.5) > 0.015) {
    throw new Error('Template harus berisi satu slide dengan ukuran A4 lanskap.');
  }
  const lock = LockService.getScriptLock();
  lock.waitLock(30000);
  try {
    const props = PropertiesService.getScriptProperties();
    if (!props.getProperty('SHEET')) {
      props.setProperty('SHEET', SpreadsheetApp.create('Respons Sertifikat - Universitas Markandeya').getId());
    }
    if (!props.getProperty('FOLDER')) {
      props.setProperty('FOLDER', DriveApp.createFolder('Sertifikat Pelatihan DIKTI - 3 Desember 2026').getId());
    }
    if (!props.getProperty('FORM')) {
      const draft = FormApp.create(ACARA, false);
      draft.setDescription('Kamis, 3 Desember 2026. Sertifikat peserta dikirim ke email yang Anda isi.');
      draft.setConfirmationMessage('Respons diterima. Silakan cek kotak masuk dan folder spam untuk sertifikat Anda.');
      draft.addTextItem().setTitle(NAMA).setRequired(true);
      draft.addTextItem().setTitle(EMAIL).setRequired(true)
        .setValidation(FormApp.createTextValidation().requireTextIsEmail().build());
      props.setProperty('FORM', draft.getId());
    }
    const form = FormApp.openById(props.getProperty('FORM'));
    const sheetId = props.getProperty('SHEET');
    if (form.getDestinationId() !== sheetId) form.setDestination(FormApp.DestinationType.SPREADSHEET, sheetId);
    props.setProperty('TEMPLATE', template.getId());
    if (!ScriptApp.getProjectTriggers().some(t => t.getHandlerFunction() === 'kirimSertifikat' && t.getTriggerSourceId() === sheetId)) {
      ScriptApp.newTrigger('kirimSertifikat').forSpreadsheet(sheetId).onFormSubmit().create();
    }
    console.log('Edit dan publikasikan formulir: ' + form.getEditUrl());
    console.log('Tautan peserta: ' + form.getPublishedUrl());
    console.log('Respons: ' + SpreadsheetApp.openById(sheetId).getUrl());
  } finally {
    lock.releaseLock();
  }
}

function kirimSertifikat(e) {
  if (!e || !e.range) throw new Error('Kirim respons melalui Google Form untuk menjalankan fungsi ini.');
  const nama = String(e.namedValues[NAMA]?.[0] || '').trim().replace(/\s+/g, ' ');
  const email = String(e.namedValues[EMAIL]?.[0] || '').trim();
  const sheet = e.range.getSheet();
  const row = e.range.getRow();
  const lock = LockService.getScriptLock();
  lock.waitLock(30000);
  let status, link;
  try {
    const headers = sheet.getRange(1, 1, 1, sheet.getLastColumn()).getDisplayValues()[0];
    const columnFor = label => {
      const index = headers.indexOf(label);
      if (index >= 0) return index + 1;
      headers.push(label);
      const column = headers.length;
      if (column > sheet.getMaxColumns()) sheet.insertColumnAfter(sheet.getMaxColumns());
      sheet.getRange(1, column).setValue(label);
      return column;
    };
    status = sheet.getRange(row, columnFor('Status Sertifikat'));
    link = sheet.getRange(row, columnFor('Tautan PDF'));
    if (['Terkirim', 'Sedang mengirim', 'Periksa pengiriman'].includes(status.getDisplayValue())) return;
    if (!nama || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw new Error('Nama atau email tidak valid.');
    if (MailApp.getRemainingDailyQuota() < 1) throw new Error('Kuota email harian habis.');
    const props = PropertiesService.getScriptProperties();
    const folder = DriveApp.getFolderById(props.getProperty('FOLDER'));
    const title = 'Sertifikat DIKTI - ' + nama.replace(/[\\/:*?"<>|]/g, '-') + ' - ' + row;
    const existing = folder.getFilesByName(title + '.pdf');
    const pdf = existing.hasNext() ? existing.next() : buatPdf_(props.getProperty('TEMPLATE'), folder, nama, title);
    link.setValue(pdf.getUrl());
    status.setValue('Sedang mengirim');
    SpreadsheetApp.flush();
    try {
      MailApp.sendEmail({
        to: email,
        subject: 'Sertifikat Peserta | Pelatihan Hibah DIKTI Universitas Markandeya',
        body: 'Yth. ' + nama + ',\n\nTerima kasih telah mengikuti ' + ACARA +
          ' pada Kamis, 3 Desember 2026. Sertifikat peserta terlampir dalam email ini.\n\nSalam,\nPanitia Universitas Markandeya',
        attachments: [pdf.getBlob()],
        name: 'Panitia Universitas Markandeya'
      });
      status.setValue('Terkirim');
    } catch (error) {
      status.setValue('Periksa pengiriman');
      throw error;
    }
  } catch (error) {
    if (status && !['Periksa pengiriman', 'Sedang mengirim', 'Terkirim'].includes(status.getDisplayValue())) {
      status.setValue('Gagal: ' + error.message);
    }
    throw error;
  } finally {
    try { SpreadsheetApp.flush(); } finally { lock.releaseLock(); }
  }
}

function buatPdf_(templateId, folder, nama, title) {
  const copy = DriveApp.getFileById(templateId).makeCopy(title);
  try {
    const deck = SlidesApp.openById(copy.getId());
    const w = deck.getPageWidth();
    const h = deck.getPageHeight();
    const box = deck.getSlides()[0].insertTextBox(nama, w * 0.225, h * 0.390, w * 0.55, h * 0.097);
    box.setContentAlignment(SlidesApp.ContentAlignment.MIDDLE);
    const text = box.getText();
    text.getParagraphStyle().setParagraphAlignment(SlidesApp.ParagraphAlignment.CENTER);
    text.getTextStyle().setFontFamily('Georgia').setBold(true).setForegroundColor('#133B69')
      .setFontSize(Math.min(w * 0.038, w * 0.84 / Array.from(nama).length));
    deck.saveAndClose();
    return folder.createFile(copy.getAs(MimeType.PDF).setName(title + '.pdf'));
  } finally {
    copy.setTrashed(true);
  }
}
