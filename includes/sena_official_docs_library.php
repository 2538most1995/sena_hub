<?php
/**
 * คลังลิงก์เอกสาร คู่มือ กฎหมาย ระเบียบ นโยบาย และหนังสือราชการ สกร. / ศธ.
 * รวบรวมและจัดหมวดหมู่จากบอร์ดองค์ความรู้ lertchaimaster.com (8 หมวดหมู่หลัก)
 */

function senaOfficialDocsSeedVersion(): string {
    return 'v1_lertchai_8boards';
}

function senaDocumentEmbedPreviewUrl(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    if (preg_match('#^https?://drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#i', $url, $m)) {
        return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    }
    return '';
}

function getSenaOfficialDocsSeed(): array {
    return array (
  0 => 
  array (
    'title' => 'จุดเน้นการดำเนินงานกรมส่งเสริมการเรียนรู้ ประจำปีงบประมาณ พ.ศ. 2569',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1NJD7HPocJ45YYZabRdxo_sxylQqw11vr/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-12-18',
    'sort_order' => 101,
  ),
  1 => 
  array (
    'title' => 'คู่มือการประเมินคุณภาพการศึกษาโดยต้นสังกัด สังกัดกรมส่งเสริมการเรียนรู้ พ.ศ. 2568',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1YcpKQf8clO3vyfxrvweEuLD-yOMwNq0g/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2026-04-15',
    'sort_order' => 102,
  ),
  2 => 
  array (
    'title' => 'แนวทางการดำเนินงาน ศูนย์การเรียนรู้ระดับตำบล-แขวง ฉบับสมบูรณ์',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1AKNbV8XDvsnI59_nh8U9yPHIqNI7m0wU/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2026-04-15',
    'sort_order' => 103,
  ),
  3 => 
  array (
    'title' => 'รวมคู่มือและเอกสารการดำเนินงานสอบเทียบสำหรับสถานศึกษา พ.ศ.2569',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/drive/folders/1pyRIg7h3G4XW0u_UkuSsc0oOWEf5lqyc?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2026-04-15',
    'sort_order' => 104,
  ),
  4 => 
  array (
    'title' => 'คู่มือการประเมินระดับการรู้หนังสือของผู้เรียน สกร. ฉบับปรับปรุง พ.ศ.2568',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/drive/folders/195v4bo6dJoGyZgqxUUUTszr-_S2mFZDE?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-08-15',
    'sort_order' => 105,
  ),
  5 => 
  array (
    'title' => 'แนวทางการจัดกิจกรรมการเรียนรู้ เพื่อเสริมสร้างพลังระหว่างวัย',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1PAxg4X38WShZV0pPMxInJo2ONz2D-Wiz/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-08-15',
    'sort_order' => 106,
  ),
  6 => 
  array (
    'title' => 'แนวทางการจัด ส่งเสริม สนับสนุน การเรียนรู้เพื่อการพัฒนาตนเอง พ.ศ. 2568',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/18gHWFCyWQwKTYaPggBkzNPtCaXOdNSaM/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-08-15',
    'sort_order' => 107,
  ),
  7 => 
  array (
    'title' => 'คู่มือการใช้งานระบบเทคโนโลยีสาสนเทศ CAPER ในการจัดการศึกษาสำหรับคนพิการ',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1tYxGqOpyqTrkMf6-K4XYaau4v98BEGZe/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-22',
    'sort_order' => 108,
  ),
  8 => 
  array (
    'title' => 'แนวทางการจัดการเรียนรู้ตลอดชีวิต',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1Or_ZZPYsu1PR_esG5SM_vM4b1vQoRWzr/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 109,
  ),
  9 => 
  array (
    'title' => 'แนวทางการเทียบโอนผลการเรียน หลักสูตรส่งเสริมการเรียนรู้ ฯ พ.ศ. 2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1-3Dr7PDSZfR1qgq5e_yZ9wEOx2PZE4ER/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 110,
  ),
  10 => 
  array (
    'title' => 'แนวทางการเทียบโอน กพช. หลักสูตรส่งเสริมการเรียนรู้ ฯ พ.ศ. 2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1r_B20uzXw9bL23ZP0_Pno3iMRuIb8VmO/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 111,
  ),
  11 => 
  array (
    'title' => 'แนวทางการพัฒนาหลักสูตร หลักสูตรส่งเสริมการเรียนรู้ ฯ พ.ศ. 2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1Vp65TgUE9qhJH1DuOfO9zbYYnotnyXdQ/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 112,
  ),
  12 => 
  array (
    'title' => 'แนวทางการจัดการเรียนรู้ หลักสูตรส่งเสริมการเรียนรู้ ฯ พ.ศ. 2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1aiJY2_g9B9p8KXN6XF1GhBGj_0CbPxTe/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 113,
  ),
  13 => 
  array (
    'title' => 'สาระการเรียนเรียนรู้ หลักสุตรส่งเสริมการเรียนรู้ ฯ พ.ศ.2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1uRR__RtjGYpTLSELz5swFgpQT6glzi5I/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-06-21',
    'sort_order' => 114,
  ),
  14 => 
  array (
    'title' => 'แนวทางการแก้ไขปัญหาเด็กและเยาวชนนอกระบบการศึกษา - BZDM พ.ค. 2568',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1cCE8pQojpDWCMonkMbhEYgM38CyRozRf/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-05-29',
    'sort_order' => 115,
  ),
  15 => 
  array (
    'title' => 'แนวทางการประเมินคุภาพภายในและการจัดทำรายงานการประเมินตนเองของสถานศึกษา สกร.',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1i8lzMALpBAOVDEJwSX9GLw9mRSpWb_Gv/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-05-29',
    'sort_order' => 116,
  ),
  16 => 
  array (
    'title' => 'เอกสารแนวทางการพัฒนาระบบการประกันคุณภาพภายในสถานศึกษาสังกัด สกร.',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1ONPvSzRFwvsJqL0OWGDuEZIaU0hYl1-K/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-05-29',
    'sort_order' => 117,
  ),
  17 => 
  array (
    'title' => 'คู่มือการดำเนินงานหลักสูตรส่งเสริมการเรียนรู้เพื่อคุณวุฒิตามระดับ พ.ศ.2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1xa-GElPp8YipHS6uabPglwcgnYyYnrik/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-05-29',
    'sort_order' => 118,
  ),
  18 => 
  array (
    'title' => 'หลักสูตรส่งเสริมการเรียนรู้เพื่อคุณวุฒิตามระดับการศึกษาขั้นพื้นฐาน พ.ศ. 2567',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1Xri4H_XS5_PNDb3Z5rl3PEX8mDe252dV/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-05-29',
    'sort_order' => 119,
  ),
  19 => 
  array (
    'title' => 'แนวทางการจัด ส่งเสริม และสนับสนุน การเรียนรู้เพื่อคุณวุฒิตามระดับ ตาม พรบ.สกร.',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/10nTciuLqrm66U2N4yxWS4Nv0yLJkJUPY/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2025-03-21',
    'sort_order' => 120,
  ),
  20 => 
  array (
    'title' => 'หลักเกณฑ์การเทียบระดับการศึกษา (ฉบับย่อ)',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1cUjGEPYhMobJVYvDXO-S__mL62b5razl/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2024-10-06',
    'sort_order' => 121,
  ),
  21 => 
  array (
    'title' => 'คู่มือการใช้งานโปรแกรมทะเบียนและวัดผลการศึกษาหลักสูตร ปวช. กลุ่มเป้าหมายนอกระบบ',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/19SBcuHqvYb-DfResImIJzx89WXdwITi3/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2024-10-06',
    'sort_order' => 122,
  ),
  22 => 
  array (
    'title' => 'แนวทางการจัดทำและพัฒนาหลักสูตรการศึกษาต่อเนื่อง',
    'description' => 'คลังเอกสาร คู่มือ และแนวทางการดำเนินงาน กรมส่งเสริมการเรียนรู้ (สกร.) (อ้างอิงบอร์ด #137 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1B1sDsrshdsEjxNzQqZD528wBPV9fKjXr/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2024-10-06',
    'sort_order' => 123,
  ),
  23 => 
  array (
    'title' => 'แนวทางการดำเนินงานศูนย์ส่งเสริมประชาธิปไตยศึกษา กศน.',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/drive/folders/1x4V041J6myrZxjns5fngw3TK7Zdc8BJl?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2023-04-11',
    'sort_order' => 131,
  ),
  24 => 
  array (
    'title' => 'แนวทางการคัดเลือกเว็บไซต์ ห้องสมุดประชาชน ปีงบประมาณ 2566',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1BSiBQs0SSkY2uW6h2kFkkLO0ymyIcNi-/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2023-03-15',
    'sort_order' => 132,
  ),
  25 => 
  array (
    'title' => 'คู่แนวทางบูรณาการความร่วมมือ การจัดอบรมหลักสูตรการดูแลผู้สูงอายุ ปีงบประมาณ 2566',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1MRUQDc_UWPsJjir3idRfY7GXcxfXk23y/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2023-03-15',
    'sort_order' => 133,
  ),
  26 => 
  array (
    'title' => 'แนวทางการดำเนินงานโครงการศูนย์ฝึกอาชีพชุมชน ปีงบประมาณ 2566',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1zFCPSGDMySKKNWHggP7Du9RYipwfkBUQ/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2023-03-15',
    'sort_order' => 134,
  ),
  27 => 
  array (
    'title' => 'แนวทางการดำเนินงานขับเคลื่อน โครงการจิตอาสาของ สำนักงาน กศน. ประจำปี 2565',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1mvhAYCLcct_Kh_jBABXVz2DXM4VcCd5M/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2022-04-13',
    'sort_order' => 135,
  ),
  28 => 
  array (
    'title' => 'แนวทางการดำเนินงาน อาสาสมัคร กศน. ฉบับปรับปรุง พ.ศ.2564',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1z6moGCzQtbW4toXJPOW3-E13Y3__ZsLs/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-11-21',
    'sort_order' => 136,
  ),
  29 => 
  array (
    'title' => 'แนวทางการประเมิน การดำเนินงานองค์กรนักศึกษา',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1TlaNtZ-RBKc5jlEZ1NwjBwZIJSSJsnYX/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-11-21',
    'sort_order' => 137,
  ),
  30 => 
  array (
    'title' => 'แนวทางการดำเนินงานโครงการศูนย์ฝึกอาชีพชุมชน ปีงบประมาณ 2565',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1nIlE3rXYmogzPlx25K5ijdWqVzgpq6U7/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-11-21',
    'sort_order' => 138,
  ),
  31 => 
  array (
    'title' => 'แนวทางการดำเนินงานโครงการภาษาต่างประเทศเพื่อการสื่อสารด้านอาชีพ ปีงบประมาณ 2565',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/15Kco8boRaW6Ea_MdXUcxkRHZuBgbGLq6/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-11-21',
    'sort_order' => 139,
  ),
  32 => 
  array (
    'title' => 'แนวทางการดำเนินงานขับเคลื่อนโครงการจิตอาสาของสำนักงาน กศน.',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/16UOCsL4hbMNxF-w3RcX1EMm89h-E1_bv/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-05-26',
    'sort_order' => 140,
  ),
  33 => 
  array (
    'title' => 'แนวทางการปฏิบัติการสร้างเครือข่ายดิจิทัลชุมชนระดับตำบล ปีงบประมาณ พ.ศ. 2564',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1f4CrArDI-EQOza_-nvSBEFcbsbKx30r7/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-03-03',
    'sort_order' => 141,
  ),
  34 => 
  array (
    'title' => 'แนวทางการดำเนินงานโครงการภาษาต่างประเทศเพื่อการสื่อสารด้านอาชีพ ปีงบประมาณ 2564',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1K5uLWnrSO6fyJs-YLNEL4rVj7bGi18n1/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2021-03-03',
    'sort_order' => 142,
  ),
  35 => 
  array (
    'title' => 'แนวทางการขับเคลื่อนการดำเนินงาน สำนักงาน กศน. ปีงบประมาณ 2563 (กศน.WOW)',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/ONIE-WOW.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2019-11-11',
    'sort_order' => 143,
  ),
  36 => 
  array (
    'title' => 'แนวทางการขับเคลื่อนนโยบายส่งเสริมการอ่านของสำนักงาน กศน. ปี 2561-2564',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/Roadmap-Reading-2561-2564.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2018-11-27',
    'sort_order' => 144,
  ),
  37 => 
  array (
    'title' => 'แนวทางการดำเนินงานศูนย์แนะแนวและประสานงาน การศึกษาพิเศษอำเภอ/เขต',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/advice-center60.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2017-08-16',
    'sort_order' => 145,
  ),
  38 => 
  array (
    'title' => 'แนวทางการดำเนินงานโครงการสถานศึกษาเศรษฐกิจพอเพียง กระทรวงศึกษาธิการ',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/cover_su17052560.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2017-05-23',
    'sort_order' => 146,
  ),
  39 => 
  array (
    'title' => 'กรอบแนวทางในการพิจารณาที่ดินที่จะใช้สร้าง กศน.ตำบล',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/LandNFEdistrict.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2016-04-16',
    'sort_order' => 147,
  ),
  40 => 
  array (
    'title' => 'ข้อสั่งการจากเลขาธิการ กศน. (จังหวัดสุโขทัย 12-13 พฤศจิกายน 2558)',
    'description' => 'แนวทางการดำเนินงานตามนโยบาย โครงการ และกิจกรรม (สำนักงาน กศน. / สกร.) (อ้างอิงบอร์ด #123 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=720.0',
    'file_type' => 'WEB',
    'doc_category' => 'คู่มือ/แนวทาง สกร.',
    'published_date' => '2015-11-14',
    'sort_order' => 148,
  ),
  41 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ผู้บริหารการศึกษา สช.',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1sKmX8PF18nxvYbNWV5HGHT0RP2yP3jo1/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 401,
  ),
  42 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ผู้บริหารการศึกษา กศน.',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1DHQIoq6LhVbY8xrQQij7GRyC0tS5wG_C/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 402,
  ),
  43 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ผู้บริหารการศึกษา สพฐ.',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1nM9-LGwmnZNXX32OtGKKH_sO958HQXH7/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 403,
  ),
  44 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ศึกษานิเทศก์',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1DoPSBq31CF46eiHk218JpkG0npA14QCG/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 404,
  ),
  45 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ผู้บริหารสถานศึกษา',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1M3Mr0-xZGPQijx6CYYep7KbO_NmCOvKn/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 405,
  ),
  46 => 
  array (
    'title' => 'คู่มือการดำเนินงานและวิธีการประเมินวิทยาฐานะ วPA ตำแหน่ง ครู',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/13d2iK9n2SZUdc_Ufj6cvfjiVPivGwJaR/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2024-06-01',
    'sort_order' => 406,
  ),
  47 => 
  array (
    'title' => 'โครงสร้างสำนักงานศึกษาธิการจังหวัดฉบับปรับปรุง',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/provincesscope.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2017-06-27',
    'sort_order' => 407,
  ),
  48 => 
  array (
    'title' => 'อำนาจหน้าที่ของศึกษาธิการจังหวัด',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/Authority-st.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2017-05-06',
    'sort_order' => 408,
  ),
  49 => 
  array (
    'title' => 'หลักสูตรเพื่อการพัฒนาข้าราชการครู ที่ผ่านเกณฑ์การรับรองโดยสถาบันคุรุพัฒนา',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/2ApprovedCourse60pct_20170403_1610.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2017-04-21',
    'sort_order' => 409,
  ),
  50 => 
  array (
    'title' => 'แนววินิจฉัย เกี่ยวกับ การตีความ ปัญหาของกฎหมาย การอุทธรณ์ และ การร้องทุกข์',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/ut-k-02-2560.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2017-03-25',
    'sort_order' => 410,
  ),
  51 => 
  array (
    'title' => 'การจัดลำดับอาวุโสในราชการ ตามที่ ก.ค.ศ.กำหนด ว 22/2555 (30 กค.2555)',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1650.0',
    'file_type' => 'WEB',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2017-02-13',
    'sort_order' => 411,
  ),
  52 => 
  array (
    'title' => 'คู่มือการบริหารงานบุคคลสำหรับข้าราชการครูและบุคลากรทางการศึกษา ของ กศจ.',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/ksg-09-04-59.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2016-04-12',
    'sort_order' => 412,
  ),
  53 => 
  array (
    'title' => 'คู่มือการปฏิบัติตามข้อบังคับว่าด้วยจรรยาบรรณข้าราชการ สป. พ.ศ.2552',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/janya290953.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2016-03-30',
    'sort_order' => 413,
  ),
  54 => 
  array (
    'title' => 'การแต่งเครื่องแบบและการประดับเครื่องราชอิสริยาภรณ์',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/Ry150_54.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-12-17',
    'sort_order' => 414,
  ),
  55 => 
  array (
    'title' => 'คู่มือการขอใบอนุญาตประกอบวิชาชีพทางการศึกษา',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/t-ksp.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-11-20',
    'sort_order' => 415,
  ),
  56 => 
  array (
    'title' => 'คู่มือการประเมินข้าราชการครูฯเพื่อให้มีวิทยฐานะและเลื่อนวิทยฐานะ (สายบริหาร)',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/1100-53-12.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-25',
    'sort_order' => 416,
  ),
  57 => 
  array (
    'title' => 'คู่มือการประเมินข้าราชการครูฯเพื่อให้มีวิทยฐานะและเลื่อนวิทยฐานะ (สายนิเทศ)',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/1100-53-14.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-25',
    'sort_order' => 417,
  ),
  58 => 
  array (
    'title' => 'คู่มือการประเมินข้าราชการครูฯเพื่อให้มีวิทยฐานะและเลื่อนวิทยฐานะ (สายการสอน)',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/1100-53-11.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-25',
    'sort_order' => 418,
  ),
  59 => 
  array (
    'title' => 'ระเบียบ ศธ. ว่าด้วยการบริหารเงินทุนหมุนเวียนเพื่อแก้ไขปัญหาหนี้สินครูฯ พ.ศ.2558',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/580514-1136.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-13',
    'sort_order' => 419,
  ),
  60 => 
  array (
    'title' => 'แบบประเมินประสิทธิภาพประสิทธิผลการปฏิบัติงานของข้าราชการครูและบุคลากรทางการศึกษา',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/st-t-b-lc.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-13',
    'sort_order' => 420,
  ),
  61 => 
  array (
    'title' => 'ระเบียบสำนักนายกรัฐมนตรีว่าด้วยการให้ข้าราชการไปศึกษา ฝึกอบรม ดูงานฯ พ.ศ.2549',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/lc311.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-03',
    'sort_order' => 421,
  ),
  62 => 
  array (
    'title' => 'พ.ร.บ.เงินเดือน เงินวิทยาฐานะและเงินประจำตำแหน่งของข้าราชการครูฯ(ฉบับ3)พ.ศ.2558',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/prb_m_3_58.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-03',
    'sort_order' => 422,
  ),
  63 => 
  array (
    'title' => 'พ.ร.บ.เงินเดือน เงินวิทยาฐานะและเงินประจำตำแหน่งของข้าราชการครูฯ(ฉบับ2)พ.ศ.2554',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/v2-54.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-03',
    'sort_order' => 423,
  ),
  64 => 
  array (
    'title' => 'พ.ร.บ.เงินเดือน เงินวิทยาฐานะและเงินประจำตำแหน่งของข้าราชการครูฯ พ.ศ.2547',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/la016.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-10-03',
    'sort_order' => 424,
  ),
  65 => 
  array (
    'title' => 'ประกาศสํานักนายกรัฐมนตรี เรื่องการกําหนดให้ใช้เครื่องหมายตําแหน่งของข้าราชการครู',
    'description' => 'คู่มือ วPA กฎหมาย และระเบียบที่เกี่ยวข้องกับข้าราชการครูและบุคลากรทางการศึกษา (อ้างอิงบอร์ด #24 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/snny-teach.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'ข้าราชการครู/วPA',
    'published_date' => '2015-09-11',
    'sort_order' => 425,
  ),
  66 => 
  array (
    'title' => 'เครื่องราชอิสริยาภรณ์ไทย ในพระบาทสมเด็จพระเจ้าอยู่หัวรัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1785.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2017-07-04',
    'sort_order' => 601,
  ),
  67 => 
  array (
    'title' => 'รวมภาพธนบัตรที่ระลึกในรัชสมัยในหลวง รัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1553.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-12-03',
    'sort_order' => 602,
  ),
  68 => 
  array (
    'title' => 'พระพุทธรูปประจำพระชนมวารของในหลวงรัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1545.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-11-20',
    'sort_order' => 603,
  ),
  69 => 
  array (
    'title' => '"เจมส์ บอนด์" รถพระที่นั่งสุดเรียบง่ายที่ใช้อัญเชิญพระบรมศพ',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1544.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-11-20',
    'sort_order' => 604,
  ),
  70 => 
  array (
    'title' => 'วัดประจำรัชกาลที่ 9 วัดพระราม 9 กาญจนาภิเษก',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1503.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-28',
    'sort_order' => 605,
  ),
  71 => 
  array (
    'title' => 'พระนามแรกประสูติของในหลวง รัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1502.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-28',
    'sort_order' => 606,
  ),
  72 => 
  array (
    'title' => '"ในหลวงรัชกาลที่9" ในความทรงจำของสวิตเซอร์แลนด์',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1501.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-28',
    'sort_order' => 607,
  ),
  73 => 
  array (
    'title' => 'คุณทองแดง สุนัขทรงเลี้ยง ประจำรัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1479.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-24',
    'sort_order' => 608,
  ),
  74 => 
  array (
    'title' => 'ลำดับราชสกุลวงศ์ของพระบาทสมเด็จพระปรมินทรมหาภูมิพลอดุลยเดช',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1477.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-24',
    'sort_order' => 609,
  ),
  75 => 
  array (
    'title' => 'มโนห์ราบัลเลต์รัชกาลที่ 9 (บัลเลต์ไทยเรื่องแรกในประวัติศาสตร์ชาติไทยและของโลก)',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1472.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-24',
    'sort_order' => 610,
  ),
  76 => 
  array (
    'title' => 'ช้างเผือกคู่พระบารมี พระบาทสมเด็จพระปรมินทรมหาภูมิพลอดุลยเดช',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1465.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 611,
  ),
  77 => 
  array (
    'title' => 'ลำดับกล้องส่วนพระองค์ของในหลวง',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1463.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 612,
  ),
  78 => 
  array (
    'title' => 'ในหลวงกับงานสิทธิมนุษยชน สิทธิของปวงชนชาวไทย',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1462.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 613,
  ),
  79 => 
  array (
    'title' => 'อุบัติเหตุครั้งสำคัญที่ทำให้ในหลวง รัชกาลที่ 9 ต้องสูญเสียพระเนตร',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1460.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 614,
  ),
  80 => 
  array (
    'title' => 'เปิดความหมายพระนามเต็ม พระบาทสมเด็จพระปรมินทรมหาภูมิพลอดุลยเดช',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1450.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 615,
  ),
  81 => 
  array (
    'title' => 'ของเล่นส่วนพระองค์ พระบาทสมเด็จพระปรมินทรมหาภูมิพลอดุลยเดช ครั้งทรงพระเยาว์',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1448.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-22',
    'sort_order' => 616,
  ),
  82 => 
  array (
    'title' => 'พระอัจฉริยภาพด้านการถ่ายภาพ พระบาทสมเด็จพระเจ้าอยู่หัวภูมิพลอดุลยเดช',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1433.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-20',
    'sort_order' => 617,
  ),
  83 => 
  array (
    'title' => 'พระราชปณิธานกีฬาอันยิ่งใหญ่ ของกษัตริย์นักกีฬา',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1432.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-20',
    'sort_order' => 618,
  ),
  84 => 
  array (
    'title' => 'เรื่องราวที่สุดแสนประทับใจ ของในหลวง-พระราชินี และรักที่ทรงมีต่อกันอย่างยาวนาน',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1425.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-18',
    'sort_order' => 619,
  ),
  85 => 
  array (
    'title' => 'แมวทรงเลี้ยงของพระบาทสมเด็จพระเจ้าอยู่หัว รัชกาลที่ 9',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1409.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-16',
    'sort_order' => 620,
  ),
  86 => 
  array (
    'title' => 'ตามรอยเรือใบ? ในหลวง',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1403.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-16',
    'sort_order' => 621,
  ),
  87 => 
  array (
    'title' => 'อาวุธคู่พระหัตถ์ ใช้ต่อสู้กับสารพัดความทุกข์ยากแร้นแค้นของพสกนิกร',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1401.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-16',
    'sort_order' => 622,
  ),
  88 => 
  array (
    'title' => 'รวมเพลงพระราชนิพนธ์ ทั้ง 48 เพลง พร้อมเนื้อร้อง',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1399.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-16',
    'sort_order' => 623,
  ),
  89 => 
  array (
    'title' => 'พระราชอารมณ์ขันของในหลวง สู่เรื่องเล่าสุดประทับใจ',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1394.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-15',
    'sort_order' => 624,
  ),
  90 => 
  array (
    'title' => 'ย้อนรอยพระยุคลบาท พ่อหลวง รัชกาลที่ 9 เสด็จประพาสต่างแดน',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1393.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-15',
    'sort_order' => 625,
  ),
  91 => 
  array (
    'title' => 'คอมพิวเตอร์ส่วนพระองค์เครื่องแรก ของพ่อหลวง',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1392.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-15',
    'sort_order' => 626,
  ),
  92 => 
  array (
    'title' => 'ส.ค.ส.พระราชทานเนื่องในโอกาสวันขึ้นปีใหม่ ปี พ.ศ.2530 - 2559',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1391.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-15',
    'sort_order' => 627,
  ),
  93 => 
  array (
    'title' => 'รางวัลและเหรียญสดุดีพระเกียรติคุณที่ทูลเกล้าฯถวายพ่อหลวง รัชกาลที่ 9 จากนานาชาติ',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1387.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-15',
    'sort_order' => 628,
  ),
  94 => 
  array (
    'title' => 'พระราชประวัติของพระบาทสมเด็จพระเจ้าอยู่หัวภูมิพลอดุลยเดช รัชกาลที่ 9 โดยสังเขป',
    'description' => 'พระราชประวัติ พระอัจฉริยภาพ และเรื่องน่ารู้เกี่ยวกับในหลวงรัชกาลที่ 9 (อ้างอิงบอร์ด #49 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/forum/index.php?topic=1380.0',
    'file_type' => 'WEB',
    'doc_category' => 'เรื่องน่ารู้พระราชประวัติ ร.9',
    'published_date' => '2016-10-14',
    'sort_order' => 629,
  ),
  95 => 
  array (
    'title' => 'ประกาศ สกร. เรื่อง การแต่งกายและเครื่องแบบปกติพนักงานราชการในสังกัด สกร.พ.ศ.2567',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1wC1qfq2aIjehTj_KvzuQv__7uh5FUKfd/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2024-06-01',
    'sort_order' => 501,
  ),
  96 => 
  array (
    'title' => 'ประกาศ สกร. เรื่อง ข้อกำหนด ข้อห้าม และข้อปฏิบัติของพนักงานราชการสังกัด สกร.',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1I3ryHpewPlehlawQUU1lNZlEdxeGtM5y/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2024-06-01',
    'sort_order' => 502,
  ),
  97 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนสำหรับตำแหน่งที่มีเหตุพิเศษ พ.ศ.2565 ฉบับที่ 3',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1sSgKKso0_gCYH-nCGVxc__PLp2uHeT7F/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 503,
  ),
  98 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนสำหรับตำแหน่งที่มีเหตุพิเศษของพนักงานราชการ พ.ศ.2561',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1HZpTH5e_oc51wR19UUZZa2GGirNEABqt/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 504,
  ),
  99 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง สิทธิประโยชน์พนักงานราชการ (ฉบับที่ 2) พ.ศ. 2560',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1qnboGOcr-y_Iun9dlCkoMmGcJKetbVHI/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 505,
  ),
  100 => 
  array (
    'title' => 'ประกาศ คพร. แนวทางการดำเนินการทางวินัยพนักงานราชการ พ.ศ. 2559',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1Nqp4dnEcTkgmr3HRY51khIxai-YOVULW/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 506,
  ),
  101 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2558 ฉบับที่ 8',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1bKJU9HhPvGTb2fqwNEJfNBeSXrj1BwyA/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 507,
  ),
  102 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2558 ฉบับที่ 7',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1qpTssJ3T25fxzFzcrMh31fFmq_Amq1FE/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 508,
  ),
  103 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2556 ฉบับที่ 6',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1SxK5U5nrYHrqzJQUNfdtd9aMXfz_Dgmw/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 509,
  ),
  104 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2555 ฉบับที่ 5',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1ujMaLDpBH-_ImgmXKfsurP-r_bja50TD/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 510,
  ),
  105 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2554 ฉบับที่ 4',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1EC8FMfXJeeM2zOQCLafK4lRZzLg6Mj6v/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 511,
  ),
  106 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2554 ฉบับที่ 3',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1IEGF0J4GBrC7lKXbYSGsiEr1MDiSnnDQ/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 512,
  ),
  107 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2554 ฉบับที่ 2',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1OyKRegsA-j7B-xyWRdYy1qLwDhorTnOL/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 513,
  ),
  108 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนของพนักงานราชการ พ.ศ. 2554',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/11yQHrILUYlHdhxfYEqEjrJlhT8DHxUTa/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 514,
  ),
  109 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง แนวทางการประเมินผลการปฏิบัติงานพนักงาน พ.ศ.2554',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1qlN_H6QKP227JYWucc_Yz0RWfQdrsyun/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 515,
  ),
  110 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง การกำหนดลักษณะงานและคุณสมบัติเฉพาะของกลุ่มงานฯ พ.ศ.2554',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1sLUO6CdJu-m7EbxGQrscDFW1bQIWjva0/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 516,
  ),
  111 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง สิทธิประโยชน์ของพนักงานราชการ พ.ศ. 2554',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/15Z0WOkM5ZDWRYjazEayPqBXNxgAFRrGD/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 517,
  ),
  112 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง หลักเกณฑ์ วิธีการและเงือนไขการสรรหาและสัญญาจ้าง พ.ศ.2562',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1qfDgu43RtkNMxT10kRz8iZqg7Avm3OaP/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 518,
  ),
  113 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง เครื่องแบบพิธีการของพนักงานราชการ พ.ศ.2552',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/19KNN9kcMK36JcLi9QFga7UCWoO-GHe5r/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 519,
  ),
  114 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนสำหรับตำแหน่งที่มีเหตุพิเศษ พ.ศ.2550 ฉบับที่ 2',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1eLnuRyDMcunCiiIp8nwr0N4y7fqp-S6P/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 520,
  ),
  115 => 
  array (
    'title' => 'ประกาศ คพร. เรื่อง ค่าตอบแทนสำหรับตำแหน่งที่มีเหตุพิเศษ พ.ศ.2550 ฉบับที่ 1',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1x1qbZzypYHP_ZTtHL_Lna4qhbSzX_jGD/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 521,
  ),
  116 => 
  array (
    'title' => 'ระเบียบสำนักนายกรัฐมนตรีว่าด้วย พนักงานราชการ (ฉบับที่ 2) พ.ศ. 2560',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1rkJrWsHyZAQGGWX2D0PQ_dKfNaNbl7T0/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 522,
  ),
  117 => 
  array (
    'title' => 'ระเบียบสำนักนายกรัฐมนตรีว่าด้วย พนักงานราชการ พ.ศ. 2547',
    'description' => 'ประกาศ คพร./สกร. ระเบียบ และสิทธิประโยชน์ของพนักงานราชการ (อ้างอิงบอร์ด #127 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1td4uKNUb8aoKlXXyA8y_JnjKZwoYsD0P/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พนักงานราชการ/สิทธิประโยชน์',
    'published_date' => '2022-07-01',
    'sort_order' => 523,
  ),
  118 => 
  array (
    'title' => 'แผนพัฒนาเศรษฐกิจ และสังคมแห่งชาติ ฉบับที่ 13 พ.ศ.2566-2570',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1IDV8Ff9PPWMhj2DNGLZWXwxkFAN0YkeU/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2025-10-17',
    'sort_order' => 221,
  ),
  119 => 
  array (
    'title' => 'เป้าหมายการพัฒนาที่ยั่งยืน SDG',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1nUA-2tlSN1vCBK8UzqrXf2dxadr_hIdd/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2025-10-17',
    'sort_order' => 222,
  ),
  120 => 
  array (
    'title' => 'แผนแม่บทภายใต้ยุทธศาสตร์ชาติ พ.ศ.2566-2580 (ฉบับแก้ไขเพิ่มเติม)',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1M1WYRDSwLckqM373F9-WiKp96FCGxecg/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2025-10-17',
    'sort_order' => 223,
  ),
  121 => 
  array (
    'title' => 'ยุทธศาสตร์ชาติ (ฉบับย่อ) พ.ศ. 2561-2580 (ภาษาไทย และ ภาษาอังกฤษ)',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/NationalStrategySummary2561-2580.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2018-10-27',
    'sort_order' => 224,
  ),
  122 => 
  array (
    'title' => 'ยุทธศาสตร์ชาติ พ.ศ. 2561-2580',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/Nationalstrategy2561-2580.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2018-10-13',
    'sort_order' => 225,
  ),
  123 => 
  array (
    'title' => 'มาตรฐานการศึกษาของชาติ พ.ศ.2561',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/The-national-educational-standards-oct2561.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2018-10-09',
    'sort_order' => 226,
  ),
  124 => 
  array (
    'title' => 'แผนปฏิรูปประเทศด้านการศึกษา วันที่ 26 กันยายน พ.ศ.2561',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/20180926_EduReformPlan.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2018-09-26',
    'sort_order' => 227,
  ),
  125 => 
  array (
    'title' => 'พระบรมราโชบายด้านการศึกษาในสมเด็จพระเจ้าอยู่หัวมหาวชิราลงกรณ บดินทรเทพยวรางกูร',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/education-king10.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2017-07-15',
    'sort_order' => 228,
  ),
  126 => 
  array (
    'title' => 'แผนการศึกษาแห่งชาติ 2560-2579 ฉบับสมบูรณ์',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/planedu-2560-2579.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2017-04-25',
    'sort_order' => 229,
  ),
  127 => 
  array (
    'title' => 'แผนพัฒนาเศรษฐกิจและสังคมแห่งชาติ ฉบับที่ 12 (พ.ศ.2560 – 2564)',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/plan-12-th-2560-2564.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2017-01-05',
    'sort_order' => 230,
  ),
  128 => 
  array (
    'title' => '(ร่าง) กรอบทิศทางแผนการศึกษาแห่งชาติ พ.ศ. 2560-2574',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/r-planing-010459.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2016-04-12',
    'sort_order' => 231,
  ),
  129 => 
  array (
    'title' => 'แผนการขับเคลื่อนกรอบคุณวุฒิแห่งชาติสู่การปฏิบัติ',
    'description' => 'แผนการศึกษาแห่งชาติ มาตรฐานการศึกษา และยุทธศาสตร์ชาติ (อ้างอิงบอร์ด #78 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/1396-file.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2015-12-11',
    'sort_order' => 232,
  ),
  130 => 
  array (
    'title' => 'ประกาศกระทรวงศึกษาธิการ เรื่อง นโยบายการตรวจราชการและติดตามประเมินผลฯ พ.ศ. 2569',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1z3olFPhBT0anl7u7zApB_Rq_1-UerpVS/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2026-01-21',
    'sort_order' => 201,
  ),
  131 => 
  array (
    'title' => 'นโยบายการศึกษา กระทรวงศึกษาธิการ ปีงบประมาณ พ.ศ.2569 - 2570',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1UiJSzIWrWt5qyxvmM-WQaJM4drTzZOxC/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2025-12-18',
    'sort_order' => 202,
  ),
  132 => 
  array (
    'title' => 'นโยบายการศึกษา กระทรวงศึกษาธิการ ปีงบประมาณ พ.ศ.2568 - 2569',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/14lcl1j9Cbffg0yRdMcSBYICod8u4W-et/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2025-10-17',
    'sort_order' => 203,
  ),
  133 => 
  array (
    'title' => 'นโยบายและจุดเน้นของกระทรวงศึกษาธิการ ปีงบประมาณ 2567',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1YzWVeqcbzynbvtThmOGqE-AVBp3wvFV0/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2023-09-14',
    'sort_order' => 204,
  ),
  134 => 
  array (
    'title' => 'นโยบายและจุดเน้นของกระทรวงศึกษาธิการ ปีงบประมาณ 2566 (ท่านตรีนุช เทียนทอง)',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1CQweoe-9wXWmfJa-EkH4D3LMJEHFFK7M/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2022-01-20',
    'sort_order' => 205,
  ),
  135 => 
  array (
    'title' => 'นโยบายและจุดเน้นของกระทรวงศึกษาธิการ ปีงบประมาณ 2565 (ท่านตรีนุช เทียนทอง)',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1RoUI6b9mbMW_NgtrNPyaUJTsRdL_mkn3/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2022-01-20',
    'sort_order' => 206,
  ),
  136 => 
  array (
    'title' => 'นโยบายและจุดเน้นการจัดการศึกษาของกระทรวงศึกษาธิการ ปีงบประมาณ 2565',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1BRBD7fEFIF9f93guW_76qgRHweijdEFT/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2021-05-01',
    'sort_order' => 207,
  ),
  137 => 
  array (
    'title' => 'นโยบายและจุดเน้นการจัดการศึกษาของกระทรวงศึกษาธิการ ปีงบประมาณ 2564 (เพิ่มเติม)',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1N4n8a1xtBhE_T8b66-WF4vfPjP-qi70i/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2021-05-01',
    'sort_order' => 208,
  ),
  138 => 
  array (
    'title' => 'นโยบายและจุดเน้นการจัดการศึกษาของกระทรวงศึกษาธิการ ปีงบประมาณ 2564',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/1Bqs7Ek6ICN8Mb31QmPE3WVhjA1aVXn1Y/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2021-05-01',
    'sort_order' => 209,
  ),
  139 => 
  array (
    'title' => 'นโยบายและจุดเน้นการจัดการศึกษาของกระทรวงศึกษาธิการ ปีงบประมาณ 2563',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/policy-p-moe-2563.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2019-08-24',
    'sort_order' => 210,
  ),
  140 => 
  array (
    'title' => 'นโยบายและจุดเน้นการจัดการศึกษาของกระทรวงศึกษาธิการ ปีงบประมาณ 2562',
    'description' => 'นโยบายและจุดเน้นการจัดการศึกษา กระทรวงศึกษาธิการ (อ้างอิงบอร์ด #146 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/policy-p-moe-2562.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'นโยบาย/แผนการศึกษา',
    'published_date' => '2019-03-05',
    'sort_order' => 211,
  ),
  141 => 
  array (
    'title' => 'พระราชบัญญัติส่งเสริมการศึกษานอกระบบและการศึกษาตามอัธยาศัย พ.ศ.2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/nfe-2551.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2023-04-08',
    'sort_order' => 301,
  ),
  142 => 
  array (
    'title' => 'พระราชบัญญัติส่งเสริมการเรียนรู้ พ.ศ.2566',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://drive.google.com/file/d/11kk2n-fauyrGri2rKYLrFhbtXVbByO2y/view?usp=sharing',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2023-04-06',
    'sort_order' => 302,
  ),
  143 => 
  array (
    'title' => 'พระราชบัญญัติสภาครูและบุคลากรทางการศึกษา พ.ศ.2546',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/sapa-2546.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 303,
  ),
  144 => 
  array (
    'title' => 'พระราชบัญญัติระเบียบข้าราชการครูและบุคลากรทางการศึกษา พ.ศ.2547 และฉบับปรับปรุง',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/ra-kru-2547.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 304,
  ),
  145 => 
  array (
    'title' => 'พระราชบัญญัติการศึกษาแห่งชาติ พ.ศ.2542 และฉบับปรับปรุงแก้ไขเพิ่มเติม',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/edu-2542-1.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 305,
  ),
  146 => 
  array (
    'title' => 'พระราชบัญญัติกองทุนเงินให้กู้ยืมเพื่อการศึกษา พ.ศ.2560',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/2017-01-31-ActLoanFundEdu2560.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-12-28',
    'sort_order' => 306,
  ),
  147 => 
  array (
    'title' => 'พระราชบัญญัติส่งเสริมการพัฒนาเด็กและเยาวชนแห่งชาติ พ.ศ.2550',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/0101-h-510331-2550.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-12-28',
    'sort_order' => 307,
  ),
  148 => 
  array (
    'title' => 'พระราชบัญญัติพื้นที่นวัตกรรมการศึกษา พ.ศ. 2562',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/Edu-innovation-2562.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-12-06',
    'sort_order' => 308,
  ),
  149 => 
  array (
    'title' => 'พระราชบัญญัติการอุดมศึกษา พ.ศ.2562',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/higher-Education-2562.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-05-01',
    'sort_order' => 309,
  ),
  150 => 
  array (
    'title' => 'พระราชบัญญัติการพัฒนาเด็กปฐมวัย พ.ศ.2562',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/childhood-2562.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-05-01',
    'sort_order' => 310,
  ),
  151 => 
  array (
    'title' => 'พระราชบัญญัติระเบียบบริหารราชการกระทรวงศึกษาธิการ (ฉบับที่ 3) พ.ศ. 2562',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/moe-ministry-3-2562.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-05-01',
    'sort_order' => 311,
  ),
  152 => 
  array (
    'title' => 'พระราชบัญญัติการศึกษาพระปริยัติธรรม พ.ศ.2562',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/edu-rel-16-04-2562.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2019-04-18',
    'sort_order' => 312,
  ),
  153 => 
  array (
    'title' => 'คำสั่ง คสช. ที่เกี่ยวข้องกับการศึกษา',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/ksc-10-2559.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2017-04-03',
    'sort_order' => 313,
  ),
  154 => 
  array (
    'title' => 'พระราชบัญญัติการอาชีวศึกษา พ.ศ. 2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/la052.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-10-13',
    'sort_order' => 314,
  ),
  155 => 
  array (
    'title' => 'พระราชบัญญัติส่งเสริมและพัฒนาคุณภาพชีวิตคนพิการ พ.ศ.2550',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/act063.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-10-11',
    'sort_order' => 315,
  ),
  156 => 
  array (
    'title' => 'พระราชบัญญัติโรงเรียนเอกชน พ.ศ.2550',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/la030.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-10-11',
    'sort_order' => 316,
  ),
  157 => 
  array (
    'title' => 'พระราชบัญญัติเครื่องแบบนักเรียน พ.ศ.2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/la053.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-10-03',
    'sort_order' => 317,
  ),
  158 => 
  array (
    'title' => 'พระราชบัญญัติระเบียบบริหารราชการกระทรวงศึกษาธิการ (ฉบับที่ 2) พ.ศ.2553',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/2307-53-2.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-10-03',
    'sort_order' => 318,
  ),
  159 => 
  array (
    'title' => 'พระราชบัญญัติลูกเสือ พ.ศ.2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/scout2551.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 319,
  ),
  160 => 
  array (
    'title' => 'พระราชบัญญัติการจัดการศึกษาสำหรับคนพิการ พ.ศ.2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/A090101.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 320,
  ),
  161 => 
  array (
    'title' => 'พระราชบัญญัติคุ้มครองเด็ก พ.ศ.2546',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/child46.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 321,
  ),
  162 => 
  array (
    'title' => 'พระราชบัญญัติระเบียบข้าราชการพลเรือน พ.ศ.2551',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/gov2551.PDF',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 322,
  ),
  163 => 
  array (
    'title' => 'พระราชบัญญัติข้อมูลข่าวสารของทางราชการ พ.ศ.2540',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/law-data-2540.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 323,
  ),
  164 => 
  array (
    'title' => 'พระราชบัญญัติความรับผิดทางละเมิดของเจ้าหน้าที่ พ.ศ.2539',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/p-law-2539.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 324,
  ),
  165 => 
  array (
    'title' => 'พระราชบัญญัติผู้สูงอายุ พ.ศ.2546',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/old-2546.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 325,
  ),
  166 => 
  array (
    'title' => 'พระราชบัญญัติระเบียบบริหารราชการกระทรวงศึกษาธิการ พ.ศ.2546',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/sortor-2546.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 326,
  ),
  167 => 
  array (
    'title' => 'พระราชบัญญัติการศึกษาภาคบังคับ พ.ศ.2545',
    'description' => 'พระราชบัญญัติและกฎหมายที่เกี่ยวข้องกับการศึกษา (อ้างอิงบอร์ด #2 · lertchaimaster.com)',
    'file_url' => 'https://www.lertchaimaster.com/doc/b-2545.pdf',
    'file_type' => 'PDF',
    'doc_category' => 'พ.ร.บ./กฎหมายการศึกษา',
    'published_date' => '2015-07-19',
    'sort_order' => 327,
  ),
);
}

function ensureSenaOfficialDocsSeeded(PDO $db): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $ver = senaOfficialDocsSeedVersion();
    try {
        $st = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $st->execute(["sena_official_docs_seed_ver"]);
        if ((string)$st->fetchColumn() === $ver) {
            return;
        }
        $existingUrls = [];
        foreach ($db->query("SELECT file_url FROM downloads WHERE COALESCE(file_url, '') <> ''") as $r) {
            $existingUrls[trim((string)$r["file_url"])] = true;
        }
        $ins = $db->prepare(
            "INSERT INTO downloads (title, description, file_path, file_url, file_type, file_size, doc_category, sort_order, is_active, created_at)
             VALUES (?, ?, '', ?, ?, '', ?, ?, 1, ?)"
        );
        foreach (getSenaOfficialDocsSeed() as $item) {
            $u = trim((string)$item["file_url"]);
            if ($u === '' || isset($existingUrls[$u])) continue;
            $dt = preg_match("/^\d{4}-\d{2}-\d{2}$/", (string)$item["published_date"])
                ? ($item["published_date"] . " 09:00:00")
                : date("Y-m-d H:i:s");
            $ins->execute([
                $item["title"],
                $item["description"],
                $u,
                $item["file_type"],
                $item["doc_category"],
                (int)$item["sort_order"],
                $dt,
            ]);
            $existingUrls[$u] = true;
        }
        $mark = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $mark->execute(["sena_official_docs_seed_ver", $ver]);
    } catch (Throwable $e) {
        error_log("ensureSenaOfficialDocsSeeded error: " . $e->getMessage());
    }
}
