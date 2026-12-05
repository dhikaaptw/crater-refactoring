from pathlib import Path
from html import escape
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, PageBreak, Table, TableStyle
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib import colors
root=Path(__file__).resolve().parent.parent
out=root/'output/pdf/Konteks-Presentasi-RE-Crater.pdf'
s=getSampleStyleSheet()
s.add(ParagraphStyle(name='BodyID',fontName='Helvetica',fontSize=10,leading=15,spaceAfter=9))
s.add(ParagraphStyle(name='PathID',fontName='Courier',fontSize=8,leading=11,spaceAfter=7,wordWrap='CJK'))
s['Heading1'].textColor=colors.HexColor('#4539a1');s['Heading1'].fontSize=17
story=[]
def p(x):story.append(Paragraph(x,s['BodyID']))
def code(x):story.append(Paragraph(escape(x),s['PathID']))
def page(x):
 if story:story.append(PageBreak())
 story.append(Paragraph(x,s['Heading1']));story.append(Spacer(1,8))
def table(rows,widths):
 t=Table([[Paragraph(escape(str(c)),s['BodyID'])for c in r]for r in rows],colWidths=widths,repeatRows=1)
 t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),colors.HexColor('#eeecfa')),('GRID',(0,0),(-1,-1),.4,colors.HexColor('#d8d6e6')),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7)]));story.append(t);story.append(Spacer(1,10))
page('Konteks untuk tim dan ChatGPT')
p('<b>Tujuan file:</b> membantu teman kelompok memahami pekerjaan Crater dan memberi bahan yang benar kepada ChatGPT saat menyusun PPT. Ini bukan laporan lengkap dan bukan slide final.')
p('<b>Presentasi:</b> 10 menit, bahasa Indonesia. Alur cerita: kenalan dengan Crater -> refactoring pada pertemuan sebelumnya -> masalah yang masih tersisa -> alasan RE -> perubahan dan hasil pengujian.')
p('<b>Sistem:</b> Crater adalah aplikasi invoice berbasis Laravel dan Vue, dengan fitur customer, invoice, estimate, payment, dan expense. Pekerjaan ini dibatasi pada penomoran dokumen serta workflow pembuatan/pengubahan invoice.')
table([['Versi','Makna'],['Before','Source Crater asli dari commit 05d5ce26. Source PHP aplikasi tidak diubah. Konfigurasi runtime lokal disiapkan terpisah.'],['After refactoring','Berdasarkan commit 21c4d929. SerialNumberFormatter sudah dirapikan; workflow invoice belum diperbaiki.'],['After RE','Hasil refactoring ditambah service penyimpanan invoice, transaksi, pembacaan ulang dengan lock, dan guard bisnis.']],[115,395])
p('<b>Kondisi demo terbaru:</b> ketiga UI memakai satu database demo, crater_re_before. Customer/invoice yang dibuat di satu versi akan muncul di versi lain setelah refresh. Tampilan data sama karena databasenya bersama; itu bukan bukti bahwa tiga implementasi telah diuji secara independen.')
p('<b>Folder lokal:</b> comparison/before, comparison/after-refactoring, comparison/after-reengineering. Folder ini berisi konfigurasi lokal dan dependency sehingga diabaikan Git; lihat petunjuk rekonstruksi dan demo pada folder reengineering.')
page('Apa yang sebelumnya direfactor?')
p('<b>Target:</b> app/Services/SerialNumberFormatter.php. Kelas ini membentuk nomor invoice, estimate, dan payment dari placeholder.')
p('<b>Alasan:</b> nama variabel kurang jelas, default ditulis langsung, padding berulang, serta pemformatan bercampur dengan perakitan nomor. Ini perbaikan struktur yang terbatas, bukan RE seluruh aplikasi.')
table([['Penanda','Perubahan'],['R1','$ob diganti $modelObject.'],['R2','Default panjang, tanggal, dan prefix menjadi konstanta bernama.'],['R3','Ternary untuk pemanggilan method menjadi if yang eksplisit.'],['R4','Hasil regex diproses per kecocokan dengan PREG_SET_ORDER.'],['R5','Aturan format dipisahkan ke formatPlaceholder().'],['R6','Padding dan pembuatan nilai acak dipisahkan ke helper.'],['R7','Fallback prefix pelanggan disederhanakan dengan ??.']],[65,445])
p('<b>Output yang dipertahankan:</b> format {{SERIES:INV}}{{DELIMITER:-}}{{SEQUENCE:5}} dengan urutan 42 menghasilkan INV-00042 pada kedua versi. Suite karakterisasi yang sama lulus 23 test / 29 assertion.')
p('<b>Bahan screenshot:</b> cukup pilih 1-2 pasangan perubahan, bukan menampilkan seluruh kelas. Contoh yang mudah: R1 dan R6.')
code('refactoring-code/before/SerialNumberFormatter.php\nrefactoring-code/after/SerialNumberFormatter.php\nsh refactoring-code/run-tests.sh')
p('<b>Penghubung ke RE:</b> refactoring ini belum mengubah cara invoice dan item disimpan. Masalah kegagalan penyimpanan masih ada pada versi asli maupun hasil refactoring.')
page('Masalah asli dan perubahan RE')
p('<b>Masalah:</b> workflow lama menyimpan induk invoice, mengganti item, pajak, dan data terkait melalui beberapa operasi tanpa satu batas transaksi di method tersebut. Jika langkah di tengah gagal, perubahan sebelumnya dapat tertinggal sebagian.')
p('<b>Contoh sederhana:</b> satu invoice memiliki apel dan jeruk. Invoice dan apel tersimpan, tetapi penyimpanan jeruk gagal. Versi lama dapat meninggalkan data tidak lengkap. Versi RE membatalkan seluruh perubahan di dalam transaksi; jika sedang edit, data sebelumnya tetap utuh.')
p('<b>Alasan memilihnya:</b> invoice adalah dokumen tagihan yang membutuhkan data konsisten. Risikonya dapat direproduksi dan dibandingkan dengan tes. Cakupannya tetap satu workflow, bukan semua fitur Crater.')
table([['Bagian','Perubahan implementasi'],['Model Invoice','createInvoice() dan updateInvoice() tetap tersedia, tetapi mendelegasikan proses ke service baru.'],['InvoiceWorkflowService','Mengatur create/update di dalam connection->transaction(). Exception memicu rollback operasi database.'],['Update','Membaca ulang baris invoice dengan lockForUpdate() sebelum perubahan.'],['Guard bisnis','Memeriksa larangan mengganti customer setelah pembayaran dan larangan menurunkan total di bawah jumlah yang dibayar, sebelum write.']],[125,385])
p('<b>Bahan screenshot kode:</b>')
code('BEFORE: comparison/before/app/Models/Invoice.php\nupdateInvoice(), sekitar baris 366-449: update -> hapus item/pajak -> createItems.\nAFTER: comparison/after-reengineering/app/Models/Invoice.php: 317-325 (delegasi).\nAFTER: comparison/after-reengineering/app/Services/InvoiceWorkflowService.php: 65-75 (transaksi, lock, guard).')
p('<b>Batas:</b> service dan transaksi merupakan inti perubahan. Tidak ada perubahan desain UI atau teknologi utama. Email/PDF/file bukan bagian rollback database; penomoran create serentak dan konkurensi multi-proses belum dibuktikan.')
page('Bukti pengujian yang boleh dipakai')
table([['Skenario','Before','Refactoring','RE'],['Create normal','Lulus','Lulus','Lulus'],['Update normal','Lulus','Lulus','Lulus'],['Tolak pergantian customer berbayar','Lulus','Lulus','Lulus'],['Tolak total di bawah pembayaran','Lulus','Lulus','Lulus'],['Rollback create saat item gagal','Gagal','Gagal','Lulus'],['Rollback update saat item gagal','Gagal','Gagal','Lulus'],['Rollback create saat pajak gagal','Gagal','Gagal','Lulus'],['Rollback update saat pajak gagal','Gagal','Gagal','Lulus']],[235,85,105,85])
p('<b>Makna 4/8 dan 8/8:</b> empat tes terakhir menguji persyaratan rollback. Jadi 4/8 bukan berarti setengah fitur Crater rusak. Jalur normal dan aturan bisnis tetap lulus pada semua versi.')
p('<b>Contoh hasil aktual - update item gagal:</b> awalnya total 20.000 dengan 2 baris item. Runner mencoba update ke 30.000, lalu sengaja menggagalkan penyimpanan item kedua melalui event model. Before/refactoring menyisakan total 30.000 dan 1 item. RE mempertahankan total 20.000 dan 2 item. Angka tersebut nilai fixture internal, bukan nominal Rupiah UI.')
code('CRATER_TEST_USE_PREFIX=1 sh reengineering/run-tests.sh\nreengineering/results/before.json\nreengineering/results/refactoring.json\nreengineering/results/reengineering.json')
p('<b>Isolasi:</b> bukti tes di atas memakai tabel r_ dalam crater_local, terpisah dari data demo UI. Setiap skenario dibatalkan sesudah observasi. Kegagalan disimulasikan oleh script, bukan dibuat manual pada invoice pengguna.')
p('<b>Bukti UI:</b> pengguna telah mencoba edit quantity dan refresh antarversi. Itu menunjukkan update berhasil serta data bersama terlihat konsisten. Untuk menguji tiap implementasi, lakukan create/update lewat masing-masing versi. Belum ada suite browser otomatis atau pengujian seluruh aplikasi.')
p('<b>Bahan screenshot:</b> hasil update_item_failure_rollback pada before dan RE, ringkasan hasil tes, serta halaman invoice. Jangan membuat bukti visual yang belum diambil.')
page('Output PPT yang diharapkan')
p('<b>Untuk teman kelompok:</b> gunakan poin berikut sebagai alur. Teks slide harus singkat; rincian disampaikan lewat speaker notes. Sisakan ruang untuk screenshot kode dan Terminal yang akan diambil sendiri oleh pengguna.')
table([['Slide','Pokok bahasan','Durasi'],['1','Kenalan dengan Crater + fitur terkait','0:45'],['2','Tiga versi dan ruang lingkup pekerjaan','0:45'],['3','Refactoring sebelumnya: alasan + contoh kode','1:00'],['4','Masalah workflow asli + analogi sederhana','1:00'],['5','Mengapa masalah ini dipilih untuk RE','1:00'],['6','Rancangan RE + potongan kode penting','1:15'],['7','Bukti gagal item: kondisi data lama vs RE','1:15'],['8','Tabel hasil 8 skenario + maknanya','1:00'],['9','Demo UI normal dan tes Terminal','1:15'],['10','Kesimpulan + batas pekerjaan','0:45']],[45,405,60])
p('<b>Untuk ChatGPT - prompt siap pakai:</b>')
p('“Baca PDF konteks ini, kemudian buat rancangan PPT 10 slide berbahasa Indonesia dengan durasi total 10 menit. Untuk setiap slide, berikan judul, 3-4 poin pendek, speaker notes yang mudah dipahami mahasiswa, dan placeholder screenshot beserta file/metode yang harus ditampilkan. Ceritakan hubungan refactoring sebelumnya dengan RE sekarang. Jelaskan mengapa edit normal terlihat sama dan mengapa perbedaan penting muncul pada kegagalan penyimpanan. Bedakan fakta yang teruji, rekomendasi, serta keterbatasan. Jangan mengarang screenshot, hasil UI otomatis, benchmark, coverage, atau klaim seluruh aplikasi sudah di-RE. Nama anggota gunakan [ISI SENDIRI].”')
p('<b>Kesimpulan utama:</b> refactoring memperjelas kode penomoran; RE memperbaiki batas penyimpanan invoice sehingga empat kasus kegagalan database yang diuji tidak meninggalkan perubahan sebagian.')
def footer(c,d):
 c.setFont('Helvetica',8);c.setFillColor(colors.grey)
 c.drawString(42,25,'Crater | Konteks tim dan ChatGPT | Bahan PPT 10 menit')
 c.drawRightString(553,25,str(d.page))
SimpleDocTemplate(str(out),pagesize=(595,842),leftMargin=42,rightMargin=42,topMargin=36,bottomMargin=42).build(story,onFirstPage=footer,onLaterPages=footer)
print(out)
