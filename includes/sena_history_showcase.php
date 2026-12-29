<?php
/**
 * ประวัติความเป็นมา สกร.ระดับอำเภอเสนา ห้องสมุดประชาชน "เฉลิมราชกุมารี"
 * ตำนานบ้านแพน หลวงพ่อปาน วัดบางนมโค และประวัติอำเภอเสนา
 * อ้างอิงข้อมูลและภาพประวัติศาสตร์จาก ห้องสมุดประชาชน "เฉลิมราชกุมารี" อำเภอเสนา (library3122.blogspot.com)
 */
require_once __DIR__ . '/sena_history_donors.php';

$historyImgBase = BASE_URL . '/uploads/history/';
$donors = getSenaLibraryDonors();
$donorCount = count($donors);

$royalGallery = [
    [
        'file' => 'royal-opening-01.jpg',
        'w' => 921, 'h' => 615,
        'title' => 'เสด็จพระราชดำเนินทรงเปิดอาคารห้องสมุด',
        'caption' => 'สมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี เสด็จพระราชดำเนินทรงเป็นองค์ประธานในพิธีเปิดอาคารห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา เมื่อวันที่ 2 สิงหาคม พ.ศ. 2542',
    ],
    [
        'file' => 'royal-opening-02.jpg',
        'w' => 904, 'h' => 594,
        'title' => 'อาคารห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
        'caption' => 'อาคารห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา ตั้งอยู่ ณ หมู่ 2 ตำบลสามกอ อำเภอเสนา ประดับธงและผ้าแพรสีม่วงรับเสด็จฯ',
    ],
    [
        'file' => 'royal-opening-03.jpg',
        'w' => 908, 'h' => 611,
        'title' => 'พสกนิกรและข้าราชการอำเภอเสนาเฝ้าฯ รับเสด็จ',
        'caption' => 'ข้าราชการ พ่อค้า และประชาชนชาวอำเภอเสนาเฝ้าฯ รับเสด็จและทูลเกล้าฯ ถวายพวงมาลัยในพิธีเปิดห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
    ],
    [
        'file' => 'royal-opening-04.jpg',
        'w' => 908, 'h' => 603,
        'title' => 'พระราชทานของที่ระลึกแก่ผู้มีอุปการคุณ',
        'caption' => 'พิธีถวายรายงานและพระราชทานเข็มสมนาคุณแก่ผู้มีอุปการคุณที่ร่วมบริจาคทุนก่อสร้างและตกแต่งห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
    ],
];

$banphaenGallery = [
    [
        'file' => 'banphaen-floating-market.jpg',
        'w' => 352, 'h' => 234,
        'caption' => 'เรือนแพและชุมชนตลาดน้ำบ้านแพนริมฝั่งแม่น้ำน้อยในอดีต ศูนย์กลางการค้าขายทางน้ำของอำเภอเสนา',
    ],
    [
        'file' => 'banphaen-old-town.jpg',
        'w' => 352, 'h' => 195,
        'caption' => 'บรรยากาศเรือนแถวไม้สองชั้นและชุมชนตลาดบ้านแพนในวันวาน',
    ],
    [
        'file' => 'banphaen-boat-gathering.jpg',
        'w' => 448, 'h' => 289,
        'caption' => 'ขบวนเรือพายของชาวบ้านแพนในงานประเพณีทางน้ำริมลำแม่น้ำน้อย',
    ],
    [
        'file' => 'banphaen-canal-life.jpg',
        'w' => 448, 'h' => 280,
        'caption' => 'วิถีชีวิตการสัญจรทางน้ำด้วยเรือพายและเรือแจวในลำคลองเขตอำเภอเสนา',
    ],
    [
        'file' => 'banphaen-water-festival.jpg',
        'w' => 448, 'h' => 326,
        'caption' => 'งานประเพณีทางน้ำและการชุมนุมเรือของชาวบ้านจากสองฝั่งลำน้ำ',
    ],
    [
        'file' => 'banphaen-boat-race.jpg',
        'w' => 352, 'h' => 201,
        'caption' => 'ประเพณีแข่งเรือยาวอันครึกครื้นของชาวบ้านแพนและลุ่มแม่น้ำน้อย',
    ],
    [
        'file' => 'banphaen-river-procession.jpg',
        'w' => 448, 'h' => 284,
        'caption' => 'ท่าเรือและขบวนเรือในงานเทศกาลท้องถิ่นริมแม่น้ำน้อย อำเภอเสนา',
    ],
    [
        'file' => 'banphaen-office-archive.jpg',
        'w' => 352, 'h' => 240,
        'caption' => 'ภาพถ่ายประวัติศาสตร์คณะข้าราชการและชาวเสนาหน้าอาคารที่ว่าการอำเภอเสนาหลังเก่า',
    ],
];

$watArchitecture = [
    [
        'file' => 'wat-bangnomkho-ubosot.jpg',
        'w' => 200, 'h' => 151,
        'badge' => 'พ.ศ. 2467',
        'title' => 'พระอุโบสถสองชั้น (ภาพสวรรค์และนรก 8 ขุม)',
        'text' => 'สร้างด้วยคอนกรีตทั้งหลังในสมัยหลวงพ่อปาน หลังคาสองชั้นมุงกระเบื้องเคลือบเหลือง-ขาว-หมากสุก บานประตูแกะสลักเรื่องพระเวสสันดรโดยนายพยุง ทรงมาลัย ชั้นบนเขียนภาพสวรรค์และพุทธประวัติ ส่วนชั้นใต้ดินมีบันไดเหล็กลงไปชมภาพปูนปั้นและจิตรกรรมเมืองนรก 8 ขุมฝีมือช่างนาคพิทักษ์ ชาวสุพรรณบุรี เพื่อเตือนสติให้ตั้งมั่นในศีล 5',
    ],
    [
        'file' => 'wat-bangnomkho-chedi.jpg',
        'w' => 200, 'h' => 309,
        'badge' => 'บูรณะปฐมฤกษ์',
        'title' => 'พระเจดีย์โบราณและเจดีย์บริวาร 4 มุม',
        'text' => 'เจดีย์เก่าแก่คู่การสร้างวัดซึ่งหลวงพ่อปานดำริให้บูรณะเป็นสิ่งแรก ใช้เวลาก่อสร้าง 2 ปี มีเจดีย์องค์เล็กรายล้อม 4 มุม ภายในบรรจุพระบรมสารีริกธาตุและพระเครื่อง 6 พิมพ์ของหลวงพ่อปาน และบูรณะเพิ่มเติมเมื่อ พ.ศ. 2500',
    ],
    [
        'file' => 'wat-bangnomkho-mondop.jpg',
        'w' => 120, 'h' => 160,
        'badge' => 'พ.ศ. 2482',
        'title' => 'มณฑปประดิษฐานรูปหล่อ 3 บูรพาจารย์',
        'text' => 'สร้างขึ้นหลังหลวงพ่อปานมรณภาพ 1 ปี โดยพระอธิการเจิมพร้อมชาวบ้าน เป็นที่ประดิษฐานรูปหล่อจำลองหลวงพ่อปาน โสนันโท หลวงพ่อแช่ม และหลวงปู่คล้าย เจ้าอาวาสองค์แรกวัดบางนมโค ให้ศิษยานุศิษย์สักการะบูชา',
    ],
    [
        'file' => 'wat-bangnomkho-view.jpg',
        'w' => 160, 'h' => 120,
        'badge' => 'พ.ศ. 2458–2479',
        'title' => 'ศาลาการเปรียญ หอสวดมนต์ กุฏิไม้สัก และเขื่อนหน้าวัด',
        'text' => 'ศาลาการเปรียญทรงไทย (พ.ศ. 2479) พร้อมหอปริยัติธรรม “โสภาวิไลธรรม” และเขื่อนหน้าวัดยาว 5 เส้น ซึ่งนายประยงค์–นางเล็ก ตั้งตรงจิตร ร่วมบริจาคทุน 120,000 บาท หอสวดมนต์ กุฏิไม้สัก 3 แถว ถังน้ำฝนคอนกรีต และอาศรมกรรมฐาน 2 ชั้น',
    ],
];

$lpPanAmulets = [
    ['file' => 'lp-pan-amulet-garuda.jpg', 'w' => 120, 'h' => 160, 'name' => 'พิมพ์ทรงครุฑ', 'note' => 'มหาอำนาจ เมตตามหานิยม'],
    ['file' => 'lp-pan-amulet-hanuman.jpg', 'w' => 119, 'h' => 160, 'name' => 'พิมพ์ทรงหนุมาน (วานร)', 'note' => 'แคล้วคลาด คงกระพัน'],
    ['file' => 'lp-pan-amulet-rooster.jpg', 'w' => 127, 'h' => 160, 'name' => 'พิมพ์ทรงไก่', 'note' => 'เมตตาค้าขาย โภคทรัพย์'],
    ['file' => 'lp-pan-amulet-hedgehog.jpg', 'w' => 133, 'h' => 160, 'name' => 'พิมพ์ทรงเม่น', 'note' => 'คุ้มครองป้องกันภัย'],
    ['file' => 'lp-pan-amulet-fish.jpg', 'w' => 118, 'h' => 160, 'name' => 'พิมพ์ทรงปลา', 'note' => 'อุดมสมบูรณ์ ค้าขายคล่อง'],
];

$watAbbots = [
    '1. เจ้าอธิการคล้าย (เจ้าอาวาสองค์แรกที่ปรากฏบันทึก)',
    '2. พระอธิการเย็น สุนทรวงษ์ (มรณภาพ พ.ศ. 2478)',
    '3. พระครูวิหารกิจจานุการ (หลวงพ่อปาน โสนันโท) — ดำรงตำแหน่งเจ้าอาวาส พ.ศ. 2478',
    '4. พระอธิการเล็ก เกสโร',
    '5. พระอธิการเจิม เกสโร',
    '6. พระมหาวีระ ถาวโร (หลวงพ่อฤาษีลิงดำ)',
    '7. พระอาจารย์อำไพ อุปเสโน',
    '8. พระครูวิหารกิจจานุยุต (อุไร กิตติสาร)',
    '9. พระครูสุวัจจริยาภรณ์',
];
?>

<section class="history-hero">
    <div class="container">
        <nav class="basic-info-breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span>ข้อมูลพื้นฐาน</span>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ประวัติความเป็นมา</span>
        </nav>

        <div class="history-hero-grid">
            <div class="history-hero-copy">
                <span class="history-hero-kicker">
                    <i data-lucide="landmark" style="width:15px;height:15px" aria-hidden="true"></i>
                    เรื่องราวหน่วยงานและมรดกท้องถิ่นอำเภอเสนา
                </span>
                <h1>ประวัติความเป็นมาและมรดกทางวัฒนธรรมอำเภอเสนา</h1>
                <p>
                    ย้อนรอยกำเนิดห้องสมุดประชาชน “เฉลิมราชกุมารี” และศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา
                    สู่เรื่องเล่าท้องถิ่นคู่ลุ่มแม่น้ำน้อย ทั้ง<strong>ตำนานบ้านแพน–คลองเจ้าเจ็ด</strong>
                    และบารมี<strong>หลวงพ่อปาน วัดบางนมโค</strong> ที่หล่อหลอมชุมชนชาวเสนามาจวบจนปัจจุบัน
                </p>

                <div class="history-stat-grid" aria-label="หมุดหมายสำคัญ">
                    <div class="history-stat-item">
                        <strong>2 ส.ค. 2542</strong>
                        <span>วันเสด็จฯ เปิดอาคารห้องสมุดฯ</span>
                    </div>
                    <div class="history-stat-item">
                        <strong><?= number_format($donorCount) ?> รายนาม</strong>
                        <span>ผู้มีอุปการคุณร่วมบริจาคทุน</span>
                    </div>
                    <div class="history-stat-item">
                        <strong>17 ตำบล</strong>
                        <span>เครือข่ายแหล่งเรียนรู้ อ.เสนา</span>
                    </div>
                    <div class="history-stat-item">
                        <strong>พ.ศ. 2310</strong>
                        <span>รากเหง้ามรดกวัดบางนมโค</span>
                    </div>
                </div>
            </div>

            <div class="history-hero-visual">
                <figure class="history-hero-photo is-primary">
                    <img
                        src="<?= e($historyImgBase . 'royal-opening-01.jpg') ?>"
                        alt="สมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี เสด็จพระราชดำเนินทรงเปิดห้องสมุดประชาชน เฉลิมราชกุมารี อำเภอเสนา"
                        width="921"
                        height="615"
                        fetchpriority="high"
                        data-lightbox-image
                        data-lightbox-caption="<?= e($royalGallery[0]['caption']) ?>"
                    >
                    <figcaption>
                        <i data-lucide="zoom-in" style="width:14px;height:14px" aria-hidden="true"></i>
                        เสด็จฯ ทรงเปิดห้องสมุดประชาชน “เฉลิมราชกุมารี” อ.เสนา · 2 ส.ค. 2542
                    </figcaption>
                </figure>
                <div class="history-hero-thumbs">
                    <figure class="history-hero-photo">
                        <img
                            src="<?= e($historyImgBase . 'royal-opening-02.jpg') ?>"
                            alt="อาคารห้องสมุดประชาชน เฉลิมราชกุมารี อำเภอเสนา"
                            width="904"
                            height="594"
                            data-lightbox-image
                            data-lightbox-caption="<?= e($royalGallery[1]['caption']) ?>"
                        >
                        <figcaption>อาคารห้องสมุดฯ หมู่ 2 ต.สามกอ</figcaption>
                    </figure>
                    <figure class="history-hero-photo">
                        <img
                            src="<?= e($historyImgBase . 'lp-pan-portrait.jpg') ?>"
                            alt="พระครูวิหารกิจจานุการ หลวงพ่อปาน วัดบางนมโค"
                            width="328"
                            height="458"
                            data-lightbox-image
                            data-lightbox-caption="พระครูวิหารกิจจานุการ (หลวงพ่อปาน โสนันโท) วัดบางนมโค อำเภอเสนา จังหวัดพระนครศรีอยุธยา"
                        >
                        <figcaption>หลวงพ่อปาน วัดบางนมโค</figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="history-tabs-shell" id="senaHistoryShowcase">
    <div class="history-tabs-bar-wrap">
        <div class="container">
            <div class="history-tablist" role="tablist" aria-label="หมวดเรื่องราวประวัติความเป็นมาอำเภอเสนา">
                <button type="button" class="history-tab" role="tab" id="tab-origin" aria-selected="true" data-history-tab="origin">
                    <i data-lucide="book-open" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>ความเป็นมาห้องสมุดฯ และ สกร.เสนา</span>
                </button>
                <button type="button" class="history-tab" role="tab" id="tab-banphaen" aria-selected="false" tabindex="-1" data-history-tab="banphaen">
                    <i data-lucide="waves" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>ตำนานบ้านแพน &amp; วิถีลุ่มน้ำน้อย</span>
                </button>
                <button type="button" class="history-tab" role="tab" id="tab-lppan" aria-selected="false" tabindex="-1" data-history-tab="lppan">
                    <i data-lucide="sparkles" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>หลวงพ่อปาน วัดบางนมโค</span>
                </button>
                <button type="button" class="history-tab" role="tab" id="tab-district" aria-selected="false" tabindex="-1" data-history-tab="district">
                    <i data-lucide="map" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>ประวัติอำเภอเสนา</span>
                </button>
            </div>
        </div>
    </div>

    <div class="container history-panels-container">
        <!-- ==================== PANEL 1: ประวัติความเป็นมา ==================== -->
        <section class="history-tabpanel" role="tabpanel" id="panel-origin" aria-labelledby="tab-origin" data-history-panel="origin">
            <div class="history-panel-inner">
                <div class="history-section-intro">
                    <span class="history-chapter-badge">บทที่ 1 · รอยพระยุคลบาทแห่งการเรียนรู้</span>
                    <h2>ความเป็นมาห้องสมุดประชาชน “เฉลิมราชกุมารี” และ สกร.ระดับอำเภอเสนา</h2>
                    <p>
                        สมเด็จพระกนิษฐาธิราชเจ้า กรมสมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี ทรงโปรดการอ่านหนังสือและทรงปรารถนาให้พสกนิกรไทยรักการอ่านอย่างกว้างขวาง เพราะหนังสือคือแหล่งวิทยาการทุกด้านที่ทุกคนเข้าถึงได้ง่ายและประหยัด
                    </p>
                </div>

                <blockquote class="history-royal-quote">
                    <div class="history-royal-quote-head">
                        <i data-lucide="quote" style="width:20px;height:20px" aria-hidden="true"></i>
                        <span>พระราชดำรัสและพระราชปรารภเกี่ยวกับการอ่านและห้องสมุดประชาชน</span>
                    </div>
                    <p>
                        “หนังสือเป็นบ่อเกิดแห่งความรู้ต่างๆ นักปราชญ์โบราณได้ใช้หนังสือบันทึกความรู้และความคิดเห็นต่างๆ ที่เป็นประโยชน์ไว้เป็นสมบัติตกทอดมาถึงสมัยปัจจุบันเป็นอันมาก เช่น กฎเกณฑ์ทางวิทยาศาสตร์และคณิตศาสตร์ เป็นต้น ... คนสมัยต่อมาได้อ่านข้อความเหล่านี้จะติดตามค้นคว้าเพิ่มเติมทำให้ความรู้ของมนุษย์กว้างขวางยิ่งขึ้น”
                    </p>
                    <p>
                        “ข้าพเจ้าอยากให้เรามีห้องสมุดที่ดี มีหนังสือครบทุกประเภทสำหรับประชาชน หนังสือที่ข้าพเจ้าคิดว่าสำคัญที่สุดอย่างหนึ่งคือ หนังสือสำหรับเด็ก วัยเด็กเป็นวัยเรียนรู้ เด็กๆ ส่วนใหญ่จะสนใจเรื่องราวต่างๆ แปลกๆ ใหม่ๆ อยู่แล้ว ถ้าเรามีหนังสือที่มีคุณค่าทั้งเนื้อหาและรูปภาพให้เขาอ่านให้ความรู้ความบันเทิง เด็กๆ จะได้เติบโตเป็นผู้ใหญ่ที่สมบูรณ์ ที่รอบรู้ มีธรรมะประจำใจ มีความรักบ้านเมือง มีความต้องการปรารถนาจะทำแต่ประโยชน์ที่สมควร”
                    </p>
                    <cite>— สมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี</cite>
                </blockquote>

                <div class="history-timeline-block">
                    <h3 class="history-subheading">
                        <i data-lucide="milestone" style="width:19px;height:19px" aria-hidden="true"></i>
                        ลำดับเหตุการณ์สำคัญในการก่อตั้ง
                    </h3>
                    <ol class="history-timeline">
                        <li>
                            <span class="history-tl-year">พ.ศ. 2540</span>
                            <div class="history-tl-body">
                                <h4>ริเริ่มโครงการจัดสร้างห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา</h4>
                                <p>
                                    เพื่อสนองพระราชปณิธานเนื่องในวโรกาสพระชนมายุครบ 3 รอบนักษัตรและปีสากลแห่งการรู้หนังสือ ศูนย์บริการการศึกษานอกโรงเรียนอำเภอเสนา ได้จัดทำโครงการจัดสร้างห้องสมุด ณ ที่ดินหมู่ที่ 2 ตำบลสามกอ อำเภอเสนา โดยขอรับการสนับสนุนงบประมาณผ่าน ฯพณฯ พงษ์อุดม ตรีสุขี สมาชิกสภาผู้แทนราษฎรจังหวัดพระนครศรีอยุธยา เขต 2 รวมวงเงิน <strong>3,159,000 บาท</strong>
                                </p>
                            </div>
                        </li>
                        <li>
                            <span class="history-tl-year">พ.ศ. 2541</span>
                            <div class="history-tl-body">
                                <h4>อนุมัติงบประมาณก่อสร้างและพลังศรัทธาชุมชนชาวเสนา</h4>
                                <p>
                                    สำนักนายกรัฐมนตรีอนุมัติงบประมาณโครงการพัฒนาตำบล ปี 2541 (งบพิเศษครั้งที่ 1) จำนวน <strong>2,734,920 บาท</strong> เป็นค่าก่อสร้างตัวอาคาร พร้อมแต่งตั้งคณะกรรมการจัดหาทุนซื้อครุภัณฑ์ วัสดุ อุปกรณ์ และตกแต่งภูมิทัศน์ทั้งภายในและภายนอกอีกประมาณ <strong>2,000,000 บาท</strong> โดยมีผู้มีอุปการคุณชาวอำเภอเสนาและใกล้เคียงร่วมบริจาคทุนกว่า <strong><?= number_format($donorCount) ?> รายนาม</strong>
                                </p>
                            </div>
                        </li>
                        <li>
                            <span class="history-tl-year">26 ก.พ. 2542</span>
                            <div class="history-tl-body">
                                <h4>ทรงสุหร่ายและทรงเจิมแผ่นศิลาฤกษ์</h4>
                                <p>
                                    เวลา 15.00 น. สมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี พระราชทานวโรกาสให้ผู้ว่าราชการจังหวัดพระนครศรีอยุธยาเข้าเฝ้าฯ ทูลเกล้าฯ ถวายแผ่นศิลาฤกษ์ห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา เพื่อทรงสุหร่ายและทรงเจิมเป็นสิริมงคล
                                </p>
                            </div>
                        </li>
                        <li class="is-featured">
                            <span class="history-tl-year">2 ส.ค. 2542</span>
                            <div class="history-tl-body">
                                <h4>เสด็จพระราชดำเนินทรงเป็นองค์ประธานเปิดอาคารห้องสมุดประชาชนฯ</h4>
                                <p>
                                    เวลา 11.00 น. สมเด็จพระเทพรัตนราชสุดาฯ สยามบรมราชกุมารี เสด็จพระราชดำเนินถึงห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา ทรงกดปุ่มไฟฟ้าเปิดผ้าแพรคลุมป้าย พระราชทานเข็มสมนาคุณแก่ผู้มีอุปการคุณ ทรงปลูกต้นไม้ (ต้นหมัน) หน้าอาคาร และเสด็จทอดพระเนตร <strong>ห้องโถงนิทรรศการเรือ ห้องวิถีชีวิตอำเภอเสนา ห้องอิเล็กทรอนิกส์ และห้องเฉลิมพระเกียรติ</strong> พร้อมมีพระปฏิสันถารกับเจ้าหน้าที่อย่างเป็นกันเอง และเปิดให้บริการแก่ประชาชนตั้งแต่วันนั้นเป็นต้นมา
                                </p>
                            </div>
                        </li>
                        <li>
                            <span class="history-tl-year">ปัจจุบัน</span>
                            <div class="history-tl-body">
                                <h4>สู่ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา (สกร.ระดับอำเภอเสนา)</h4>
                                <p>
                                    จากศูนย์บริการการศึกษานอกโรงเรียนและ กศน.อำเภอเสนา พัฒนาสู่ <strong>ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา</strong> ภายใต้กรมส่งเสริมการเรียนรู้ (สกร.) ขับเคลื่อนการเรียนรู้เพื่อคุณวุฒิ การเรียนรู้เพื่อการพัฒนาตนเอง และการเรียนรู้ตลอดชีวิต ผ่านห้องสมุดประชาชน “เฉลิมราชกุมารี” และ ศกร.ระดับตำบลครบทั้ง 17 ตำบล
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="history-gallery-section">
                    <div class="history-gallery-head">
                        <h3 class="history-subheading">
                            <i data-lucide="images" style="width:19px;height:19px" aria-hidden="true"></i>
                            ประมวลภาพประวัติศาสตร์วันเสด็จพระราชดำเนิน (2 สิงหาคม พ.ศ. 2542)
                        </h3>
                        <span class="history-gallery-hint"><i data-lucide="zoom-in" style="width:14px;height:14px" aria-hidden="true"></i> คลิกที่ภาพเพื่อขยายขนาดใหญ่</span>
                    </div>
                    <div class="history-photo-grid is-royal">
                        <?php foreach ($royalGallery as $idx => $photo): ?>
                        <figure class="history-photo-card">
                            <div class="history-photo-frame">
                                <img
                                    src="<?= e($historyImgBase . $photo['file']) ?>"
                                    alt="<?= e($photo['title']) ?>"
                                    width="<?= (int)$photo['w'] ?>"
                                    height="<?= (int)$photo['h'] ?>"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="<?= e($photo['caption']) ?>"
                                >
                            </div>
                            <figcaption>
                                <strong><?= e($photo['title']) ?></strong>
                                <span><?= e($photo['caption']) ?></span>
                            </figcaption>
                        </figure>
                        <?php endforeach; ?>
                    </div>
                </div>

                <section class="history-accordion" aria-label="ทำเนียบผู้มีอุปการคุณ">
                    <details class="history-details">
                        <summary class="history-details-summary">
                            <span class="history-details-title">ทำเนียบผู้มีอุปการคุณร่วมบริจาคทุนตกแต่งห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา (<?= number_format($donorCount) ?> รายนาม)</span>
                            <span class="history-details-badge">คลิกเพื่อดูรายนามทั้งหมด</span>
                        </summary>
                        <div class="history-details-body">
                            <div class="history-donor-summary-pills">
                                <span>ผู้บริจาค 100,000 บาท: <strong>1 รายนาม</strong></span>
                                <span>ผู้บริจาค 20,000 บาท: <strong>47 รายนาม</strong></span>
                                <span>ผู้บริจาค 10,000 บาท: <strong>89 รายนาม</strong></span>
                            </div>
                            <div class="history-donor-search-wrap">
                                <input type="search" id="historyDonorSearch" placeholder="ค้นหารายนามผู้มีอุปการคุณ..." aria-label="ค้นหารายนามผู้มีอุปการคุณ">
                            </div>
                            <ol class="history-donor-grid" id="historyDonorGrid">
                                <?php foreach ($donors as $dn): ?>
                                <li data-donor-name="<?= e($dn['name']) ?>">
                                    <span class="history-donor-no"><?= (int)$dn['no'] ?>.</span>
                                    <span class="history-donor-name"><?= e($dn['name']) ?></span>
                                    <span class="history-donor-amt"><?= e($dn['amount']) ?></span>
                                </li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    </details>
                </section>
            </div>
        </section>

        <!-- ==================== PANEL 2: ตำนานบ้านแพน ==================== -->
        <section class="history-tabpanel" role="tabpanel" id="panel-banphaen" aria-labelledby="tab-banphaen" data-history-panel="banphaen" hidden="until-found">
            <div class="history-panel-inner">
                <div class="history-section-intro">
                    <span class="history-chapter-badge is-river">บทที่ 2 · ตำนานลุ่มแม่น้ำน้อย</span>
                    <h2>ตำนานบ้านแพน คลองเจ้าเจ็ด และวิถีชีวิตชาวเสนาในอดีต</h2>
                    <p>
                        ย่านแหล่งแห่งที่ภายในอำเภอเสนาล้วนมีชื่อเรียกอันเปี่ยมความหมาย สะท้อนผ่านเรื่องเล่ามุขปาฐะของคนรุ่นเก่าเกี่ยวกับสายน้ำ เรือสำเภา การค้า และวิถีชีวิตผู้คนริมสองฝั่งแม่น้ำน้อย
                    </p>
                </div>

                <div class="history-feature-split">
                    <div class="history-feature-text">
                        <span class="history-mini-kicker">ตำนานเรือสำเภาอับปาง</span>
                        <h3>กำเนิดชื่อ “บ้านแพน — โคกเสื่อ — วัดกระโดงทอง”</h3>
                        <p>
                            ตามตำนานเล่าขานแต่เดิมมี<strong>สำเภาใหญ่</strong>ล่องมาตามคลองรางจระเข้ เมื่อถึงปากคลองซึ่งมีกระแสน้ำวนเชี่ยวกราก เรือสำเภาเสียการทรงตัวกระแทกริมตลิ่งและลอยไร้ทิศทางไปอับปางลงที่ท้ายคลอง เหลือเพียง<strong>เสากระโดงเรือ</strong>โผล่พ้นผิวน้ำ ส่วนข้าวของสัมภาระลอยกระจายไปตามลำน้ำ
                        </p>
                        <div class="history-origin-trio">
                            <div class="history-origin-chip">
                                <strong>บ้านแพน (วัดบ้านแพน)</strong>
                                <p>ชาวบ้านช่วยกันลาก<strong>เสื่อลำแพน</strong>ที่ลอยไปติดเนินดินขึ้นมาตากจนแห้ง จึงเรียกย่านนั้นว่า “บ้านแพน” เดิมเป็นที่ตั้งวัดจันทรคูหาวาส (สมัยอยุธยา) ภายหลังเรียก “วัดบ้านแพน” และกลายเป็นชุมทางเรือค้าขายและที่ตั้งที่ว่าการอำเภอเสนา</p>
                            </div>
                            <div class="history-origin-chip">
                                <strong>โคกเสื่อ (วัดโคกเสือ)</strong>
                                <p><strong>เสื่อกก</strong>ที่ลอยไปติดใกล้โคกใหญ่ ชาวบ้านนำไปตากบนโคกจนเรียกกันว่า “โคกเสื่อ” ซึ่งเป็นพื้นที่วัดโบราณสมัยอยุธยา ภายหลังเรียกเพี้ยนเป็น “วัดโคกเสือ” ในปัจจุบัน</p>
                            </div>
                            <div class="history-origin-chip">
                                <strong>วัดกระโดงทอง</strong>
                                <p>พ่อค้านายสำเภาสร้างวัดขึ้นเพื่อเตือนใจในสัจธรรมชีวิต และนำ<strong>เสากระโดงเรือ</strong>ตั้งไว้เป็นสัญลักษณ์ ขนานนามว่า “วัดเสากระโดงทอง” ก่อนเหลือชื่อ “วัดกระโดงทอง” มีหลักฐานการสร้างราว พ.ศ. 2400 ได้รับพระราชวิสุงคามสีมา พ.ศ. 2473</p>
                            </div>
                        </div>
                    </div>
                    <div class="history-feature-media">
                        <figure class="history-photo-card is-tall">
                            <div class="history-photo-frame">
                                <img
                                    src="<?= e($historyImgBase . 'banphaen-floating-market.jpg') ?>"
                                    alt="เรือนแพและชุมชนตลาดน้ำบ้านแพนริมฝั่งแม่น้ำน้อยในอดีต"
                                    width="352"
                                    height="234"
                                    fetchpriority="low"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="<?= e($banphaenGallery[0]['caption']) ?>"
                                >
                            </div>
                            <figcaption>
                                <strong>เรือนแพและตลาดน้ำบ้านแพนในอดีต</strong>
                                <span>ชุมทางสายน้ำและศูนย์กลางการค้าขายอันรุ่งเรืองริมแม่น้ำน้อย</span>
                            </figcaption>
                        </figure>
                        <figure class="history-photo-card">
                            <div class="history-photo-frame">
                                <img
                                    src="<?= e($historyImgBase . 'banphaen-old-town.jpg') ?>"
                                    alt="บรรยากาศอาคารไม้และชุมชนตลาดบ้านแพนในอดีต"
                                    width="352"
                                    height="195"
                                    fetchpriority="low"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="<?= e($banphaenGallery[1]['caption']) ?>"
                                >
                            </div>
                            <figcaption>
                                <strong>ย่านเรือนแถวไม้ตลาดบ้านแพน</strong>
                                <span>วิถีการค้าและชุมชนริมน้ำอันอบอุ่นของชาวอำเภอเสนา</span>
                            </figcaption>
                        </figure>
                    </div>
                </div>

                <div class="history-dual-cards">
                    <article class="history-story-card">
                        <div class="history-story-icon"><i data-lucide="compass" style="width:20px;height:20px" aria-hidden="true"></i></div>
                        <h3>คลองเจ้าเจ็ด — อู่ข้าวอู่น้ำ 7 ประการ</h3>
                        <p>
                            คลองเจ้าเจ็ดเป็นสายน้ำที่บรรจบกับแม่น้ำน้อยสายเก่า เป็นเส้นเลือดหล่อเลี้ยงชาวตำบลเจ้าเจ็ดและเจ้าเสด็จ มีคำบอกเล่าถึงที่มาของชื่อ “เจ้าเจ็ด” เป็น 2 นัย คือ เคยเป็นที่ประทับของพระราชวงศ์ชั้นสูงแห่งกรุงศรีอยุธยาเมื่อคราวลี้ภัย และอีกนัยหนึ่งหมายถึงความอุดมสมบูรณ์ยิ่งใหญ่ถึง <strong>7 ประการ</strong> ได้แก่ <strong>หนุ่ม · สาว · น้ำ · นา · ข้าว · ปลา · กุ้ง</strong> ซึ่งเป็นที่พบปะล่องเรือของหนุ่มสาวจากสุพรรณบุรี วิเศษชัยชาญ เมืองนนท์ และลำลูกกา และปัจจุบันถูกนำมาเป็นตราสัญลักษณ์เทศบาลตำบลเจ้าเจ็ด
                        </p>
                    </article>

                    <article class="history-story-card">
                        <div class="history-story-icon"><i data-lucide="crown" style="width:20px;height:20px" aria-hidden="true"></i></div>
                        <h3>ตำบลเจ้าเสด็จ — รอยเสด็จประพาสทางชลมารค</h3>
                        <p>
                            ตั้งอยู่ทางเหนือของตำบลเจ้าเจ็ด ได้รับการตั้งชื่อจากการเสด็จประพาสทางชลมารคของพระมหากษัตริย์ไทย 2 คราว โดยเฉพาะเมื่อวันที่ <strong>18 พฤศจิกายน พ.ศ. 2466</strong> พระบาทสมเด็จพระมงกุฎเกล้าเจ้าอยู่หัว (รัชกาลที่ 6) เสด็จประพาสผ่านลำคลองเจ้าเจ็ดเพื่อทรงเยี่ยมพระสหายที่เมืองสุพรรณบุรี ระหว่างทางทรงประทับผ่อนคลายพระอิริยาบถ ณ คุ้งน้ำที่ชาวบ้านเรียกขานว่า <strong>“คุ้งโพล้เพล้”</strong> (หมู่ที่ 1 ตำบลเจ้าเสด็จในปัจจุบัน)
                        </p>
                    </article>
                </div>

                <div class="history-lifestyle-block">
                    <h3 class="history-subheading">
                        <i data-lucide="home" style="width:19px;height:19px" aria-hidden="true"></i>
                        วิถีชีวิตชาวบ้านแพนในวันวาน (6 มิติแห่งภูมิปัญญา)
                    </h3>
                    <div class="history-lifestyle-grid">
                        <div class="history-life-card">
                            <h4>ที่อยู่อาศัยและเรือนแพ</h4>
                            <p>อาศัยอยู่บนแพไม้ไผ่ปูพื้นกระดานมุงสังกะสีหรือใบจากเรียงรายริมน้ำ ส่วนบนบกปลูกบ้านไม้สองชั้นเป็นตึกแถวและเรือนไทยยกใต้ถุนสูงมุงกระเบื้องเกล็ดปลา อยู่ร่วมกันเป็นครอบครัวใหญ่</p>
                        </div>
                        <div class="history-life-card">
                            <h4>อาชีพ การค้า และภูมิปัญญาอาหาร</h4>
                            <p>ทำนาลงแขกเกี่ยวข้าว ค้าขายพืชผักปลูกเองทางเรือหนาแน่นบริเวณประตูน้ำเจ้าเจ็ด อาหารหลักคือปลาในแม่น้ำ มีภูมิปัญญานำหัวปลามาเคี่ยวเป็นน้ำมันปลาใช้ในครัวเรือน</p>
                        </div>
                        <div class="history-life-card">
                            <h4>ท่าเรือและการคมนาคม</h4>
                            <p>ใช้เรือหางยาวและเรือโดยสารเป็นหลัก มีท่าเรือเขียว ท่าเรือแดง ท่าเรือขาว เชื่อมสายบางซ้าย–สุพรรณบุรี และเดินเรือค้าขายไปกรุงเทพฯ ตลอดวันและคืน รอบท่าเรือคึกคักด้วยร้านกาแฟและก๋วยเตี๋ยว</p>
                        </div>
                        <div class="history-life-card">
                            <h4>เศรษฐกิจและสังคมพึ่งพาอาศัย</h4>
                            <p>ชาวบ้านใช้จ่ายประหยัด เก็บหอมรอบริบ ชุมชนปลอดภัยแทบไม่มีการจี้ปล้น รู้จักช่วยเหลือเอื้อเฟื้อกันทั่วหมู่บ้าน ตลาดเสนาถือเป็นย่านการค้าที่เจริญรุ่งเรืองรองจากตัวเมืองอยุธยา</p>
                        </div>
                        <div class="history-life-card">
                            <h4>วิถีสุขภาพและแสงสว่าง</h4>
                            <p>อากาศและอาหารสะอาดปราศจากสารเคมี ใช้ตะเกียงไต้ เหล็กไฟหินก้านโสน และเทียนทำมือ ก่อนมีโรงปั่นไฟฟ้าและน้ำประปา เวลาเจ็บป่วยรุนแรงจะพายเรือหรือเหมาเรือไปยังโรงพยาบาลพระนครศรีอยุธยา</p>
                        </div>
                        <div class="history-life-card">
                            <h4>ศาสนา งานวัด และประเพณี</h4>
                            <p>นับถือพระพุทธศาสนาและประเพณีไทย–จีนอย่างเรียบง่าย ในวันสำคัญหนุ่มสาวจะลงเรือไปร่วมงานวัดใหญ่ เช่น วัดบางนมโค วัดเกาะ และวัดหัวเวียง ชมลิเก รำวง และหนังกลางแปลงอย่างสนุกสนาน</p>
                        </div>
                    </div>
                </div>

                <div class="history-gallery-section">
                    <div class="history-gallery-head">
                        <h3 class="history-subheading">
                            <i data-lucide="camera" style="width:19px;height:19px" aria-hidden="true"></i>
                            คลังภาพเก่าบ้านแพนและวิถีชีวิตริมแม่น้ำน้อย
                        </h3>
                        <span class="history-gallery-hint"><i data-lucide="zoom-in" style="width:14px;height:14px" aria-hidden="true"></i> คลิกที่ภาพเพื่อขยายขนาดใหญ่</span>
                    </div>
                    <div class="history-photo-grid is-archive">
                        <?php foreach ($banphaenGallery as $photo): ?>
                        <figure class="history-photo-card is-compact">
                            <div class="history-photo-frame">
                                <img
                                    src="<?= e($historyImgBase . $photo['file']) ?>"
                                    alt="<?= e($photo['caption']) ?>"
                                    width="<?= (int)$photo['w'] ?>"
                                    height="<?= (int)$photo['h'] ?>"
                                    fetchpriority="low"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="<?= e($photo['caption']) ?>"
                                >
                            </div>
                            <figcaption><span><?= e($photo['caption']) ?></span></figcaption>
                        </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================== PANEL 3: หลวงพ่อปาน วัดบางนมโค ==================== -->
        <section class="history-tabpanel" role="tabpanel" id="panel-lppan" aria-labelledby="tab-lppan" data-history-panel="lppan" hidden="until-found">
            <div class="history-panel-inner">
                <div class="history-section-intro">
                    <span class="history-chapter-badge is-gold">บทที่ 3 · ปูชนียาจารย์คู่แผ่นดินเสนา</span>
                    <h2>หลวงพ่อปาน วัดบางนมโค (พระครูวิหารกิจจานุการ)</h2>
                    <p>
                        วัดบางนมโค หมู่ที่ 2 ตำบลบางนมโค อำเภอเสนา จังหวัดพระนครศรีอยุธยา ห่างจากที่ว่าการอำเภอเสนาประมาณ 2 กิโลเมตร เป็นวัดโบราณสถานริมฝั่งขวาแม่น้ำน้อยที่รุ่งเรืองด้วยบารมีธรรมและเมตตาบารมีของ <strong>หลวงพ่อปาน โสนันโท</strong>
                    </p>
                </div>

                <div class="history-lppan-hero">
                    <figure class="history-lppan-portrait">
                        <img
                            src="<?= e($historyImgBase . 'lp-pan-portrait.jpg') ?>"
                            alt="พระครูวิหารกิจจานุการ หลวงพ่อปาน โสนันโท วัดบางนมโค"
                            width="328"
                            height="458"
                            fetchpriority="low"
                            loading="lazy"
                            data-lightbox-image
                            data-lightbox-caption="พระครูวิหารกิจจานุการ (หลวงพ่อปาน โสนันโท) แห่งวัดบางนมโค อำเภอเสนา จังหวัดพระนครศรีอยุธยา"
                        >
                        <figcaption>พระครูวิหารกิจจานุการ (หลวงพ่อปาน โสนันโท)</figcaption>
                    </figure>

                    <div class="history-lppan-bio">
                        <span class="history-mini-kicker is-gold">ประวัติโดยสังเขป</span>
                        <h3>พระเถระผู้ทรงวิทยาคุณ แพทย์แผนโบราณ และนักก่อสร้างผู้เปี่ยมเมตตา</h3>
                        <p>
                            <strong>หลวงพ่อปาน</strong> ชาตกาลเมื่อวันศุกร์ที่ <strong>16 กรกฎาคม พ.ศ. 2418</strong> (ขึ้น 14 ค่ำ เดือน 8) ณ ตำบลบางนมโค อำเภอเสนา เป็นบุตรคนสุดท้องในจำนวน 7 คนของนายอาดและนางอิ่ม สุทธาวงศ์ อาชีพทำนา โยมบิดาตั้งชื่อว่า “ปาน” เพราะมีปานแดงตั้งแต่โคนถึงปลายนิ้วก้อยมือซ้าย
                        </p>
                        <p>
                            อุปสมบทเมื่อวันที่ <strong>1 เมษายน พ.ศ. 2438</strong> ณ วัดบางนมโค โดยมี <strong>หลวงพ่อสุ่น วัดบางปลาหมอ</strong> เป็นพระอุปัชฌาย์, พระอาจารย์จ้อย วัดบ้านแพน เป็นพระกรรมวาจาจารย์ และพระอาจารย์อุ่ม วัดสุธาโภชน์ เป็นพระอนุสาวนาจารย์ ท่านเป็นนักธรรมฝีปากเอก เทศน์อบรมประชาชนอย่างไพเราะ (รวมถึงเทศน์โปรดนักโทษประหาร ณ วัดสามกอ) เชี่ยวชาญวิปัสสนากรรมฐาน และเป็น<strong>แพทย์แผนโบราณ</strong>ตามตราตั้งกระทรวงสาธารณสุข บำบัดรักษาผู้เจ็บป่วยด้วยยาสมุนไพร (ใบมะกา ข่า หญ้าแพรก) จนต้องสร้างศาลาสำหรับรักษาคนไข้
                        </p>
                        <div class="history-lppan-milestones">
                            <div><span>16 ก.ค. 2418</span><strong>ชาตกาล ณ ต.บางนมโค</strong></div>
                            <div><span>1 เม.ย. 2438</span><strong>อุปสมบท ณ วัดบางนมโค</strong></div>
                            <div><span>6 พ.ย. 2474</span><strong>พระราชทานสมณศักดิ์ “พระครูวิหารกิจจานุการ”</strong></div>
                            <div><span>26 ก.ค. 2481</span><strong>มรณภาพ สิริอายุ 63 ปี</strong></div>
                        </div>
                    </div>
                </div>

                <div class="history-dual-cards">
                    <article class="history-story-card is-gold-tint">
                        <div class="history-story-icon is-gold"><i data-lucide="landmark" style="width:20px;height:20px" aria-hidden="true"></i></div>
                        <h3>ที่มาชื่อ “ล้างนมโค → วัดบางนมโค” (พ.ศ. 2310)</h3>
                        <p>
                            วัดบางนมโคสันนิษฐานว่าสร้างขึ้นในสมัยกรุงศรีอยุธยาตอนปลาย มีเนื้อที่ 24 ไร่ 3 งาน 21 วา เมื่อคราวทัพพม่าตั้งค่ายที่สีกุก อำเภอบางบาล ในปี พ.ศ. 2310 ได้กวาดต้อนผู้คนและโคกระบือในทุ่งแถบนี้ไปเป็นเสบียงจนแทบหมดสิ้น ชาวบ้านจึงเรียกย่านนี้ว่า <strong>“ล้างนมโค”</strong> ต่อมาเห็นว่าท้องทุ่งแถบนี้มีวัวเลี้ยงอุดมสมบูรณ์กว่าสัตว์อื่น จึงเปลี่ยนมาเรียกเป็นสิริมงคลว่า <strong>“บางนมโค”</strong> และกลายมาเป็นชื่อ <strong>“วัดบางนมโค”</strong> สืบมา
                        </p>
                    </article>

                    <article class="history-story-card is-gold-tint">
                        <div class="history-story-icon is-gold"><i data-lucide="flame" style="width:20px;height:20px" aria-hidden="true"></i></div>
                        <h3>ประเพณีงานประจำปีปิดทองหลวงพ่อปาน</h3>
                        <p>
                            สืบสานมาตั้งแต่สมัยหลวงพ่อปานยังมีชีวิตอยู่ โดยจัดงานไหว้พระประธาน <strong>“พระพุทธโสนันทะ”</strong> ในวันขึ้น <strong>1–3 ค่ำ เดือนอ้าย</strong> สมัยโบราณผู้คนจากสุพรรณบุรีล่องมาตามคลองเจ้าเจ็ด ชาวอ่างทองล่องมาทางผักไห่ เต็มไปด้วยเรือพาย เรือแจว เรือมาด และเสียงเพลงเรือครึกครื้น ทางวัดตั้งโรงทานและศาลาพักแรมรับรองศิษยานุศิษย์ และยังคงมีพุทธศาสนิกชนรวมถึงคนรุ่นใหม่เดินทางมากราบไหว้ปิดทองเนืองแน่นทุกปี
                        </p>
                    </article>
                </div>

                <div class="history-arch-block">
                    <h3 class="history-subheading">
                        <i data-lucide="building-2" style="width:19px;height:19px" aria-hidden="true"></i>
                        ปูชนียสถานและสถาปัตยกรรมสำคัญภายในวัดบางนมโค
                    </h3>
                    <div class="history-arch-grid">
                        <?php foreach ($watArchitecture as $arch): ?>
                        <article class="history-arch-card">
                            <div class="history-arch-media">
                                <img
                                    src="<?= e($historyImgBase . $arch['file']) ?>"
                                    alt="<?= e($arch['title']) ?>"
                                    width="<?= (int)$arch['w'] ?>"
                                    height="<?= (int)$arch['h'] ?>"
                                    fetchpriority="low"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="<?= e($arch['title'] . ' — ' . $arch['text']) ?>"
                                >
                                <span class="history-arch-badge"><?= e($arch['badge']) ?></span>
                            </div>
                            <div class="history-arch-body">
                                <h4><?= e($arch['title']) ?></h4>
                                <p><?= e($arch['text']) ?></p>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="history-sacred-showcase">
                    <div class="history-sacred-copy">
                        <span class="history-mini-kicker is-gold">พุทธคุณคู่ศีล 5</span>
                        <h3>พระพิมพ์ทรงสัตว์ 6 แบบ ผ้ายันต์เกราะเพชร และพระคาถาปัจเจกะโพธิ์โปรดสัตว์</h3>
                        <p>
                            หลวงพ่อปานได้สร้างพระเครื่องเนื้อดินเผาทรงสัตว์อันเลื่องชื่อไว้ครบ <strong>6 พิมพ์</strong> ได้แก่ <strong>1. ครุฑ · 2. วานร (หนุมาน) · 3. ไก่ · 4. เม่น · 5. นก · 6. ปลา</strong> พร้อมผ้ายันต์เกราะเพชร เหรียญ ลูกอม ตะกรุด และแหวนพระ โดยท่านวางข้อธรรมอันงดงามว่า ผู้รับพระไปบูชาจักต้องตั้งมั่นใน<strong>ศีล 5</strong> และความดีงาม จึงจะเกิดผลคุ้มครองและเป็นสิริมงคลอย่างแท้จริง
                        </p>
                        <div class="history-amulet-strip">
                            <?php foreach ($lpPanAmulets as $am): ?>
                            <figure class="history-amulet-tile">
                                <img
                                    src="<?= e($historyImgBase . $am['file']) ?>"
                                    alt="พระเครื่องหลวงพ่อปาน <?= e($am['name']) ?>"
                                    width="<?= (int)$am['w'] ?>"
                                    height="<?= (int)$am['h'] ?>"
                                    fetchpriority="low"
                                    loading="lazy"
                                    data-lightbox-image
                                    data-lightbox-caption="พระเครื่องหลวงพ่อปาน วัดบางนมโค — <?= e($am['name'] . ' (' . $am['note'] . ')') ?>"
                                >
                                <figcaption>
                                    <strong><?= e($am['name']) ?></strong>
                                    <span><?= e($am['note']) ?></span>
                                </figcaption>
                            </figure>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <figure class="history-yantra-card">
                        <img
                            src="<?= e($historyImgBase . 'lp-pan-yantra.jpg') ?>"
                            alt="ผ้ายันต์เกราะเพชรและภาพบูชาหลวงพ่อปาน วัดบางนมโค"
                            width="437"
                            height="616"
                            fetchpriority="low"
                            loading="lazy"
                            data-lightbox-image
                            data-lightbox-caption="ผ้ายันต์เกราะเพชรและภาพบูชาหลวงพ่อปาน วัดบางนมโค อำเภอเสนา"
                        >
                        <figcaption>ผ้ายันต์เกราะเพชรและภาพบูชาหลวงพ่อปาน</figcaption>
                    </figure>
                </div>

                <section class="history-accordion" aria-label="ลำดับเจ้าอาวาสวัดบางนมโค">
                    <details class="history-details">
                        <summary class="history-details-summary">
                            <span class="history-details-title">ลำดับเจ้าอาวาสวัดบางนมโคตามบันทึกประวัติศาสตร์ (9 รูป)</span>
                            <span class="history-details-badge">เปิดอ่าน</span>
                        </summary>
                        <div class="history-details-body">
                            <ul class="history-abbot-list">
                                <?php foreach ($watAbbots as $abbot): ?>
                                <li><?= e($abbot) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </details>
                </section>
            </div>
        </section>

        <!-- ==================== PANEL 4: ประวัติอำเภอเสนา ==================== -->
        <section class="history-tabpanel" role="tabpanel" id="panel-district" aria-labelledby="tab-district" data-history-panel="district" hidden="until-found">
            <div class="history-panel-inner">
                <div class="history-section-intro">
                    <span class="history-chapter-badge is-district">บทที่ 4 · แผ่นดินแขวงขุนเสนา</span>
                    <h2>ประวัติอำเภอเสนา จังหวัดพระนครศรีอยุธยา</h2>
                    <p>
                        เรียบเรียงจากคำบอกเล่าของนายสมพงษ์ ตรีสุขี (อดีต ส.ส.พระนครศรีอยุธยา) และบรรยายสรุปอำเภอเสนา พ.ศ. 2529 แสดงให้เห็นพัฒนาการของ “แขวงขุนเสนา” คู่กรุงศรีอยุธยามาตั้งแต่วันสถาปนาราชธานี
                    </p>
                </div>

                <div class="history-district-grid">
                    <div class="history-district-copy">
                        <h3 class="sr-only">ลำดับเหตุการณ์ประวัติอำเภอเสนา</h3>
                        <ol class="history-timeline">
                            <li>
                                <span class="history-tl-year">พ.ศ. 1893</span>
                                <div class="history-tl-body">
                                    <h4>สมัยกรุงศรีอยุธยา — แขวงขุนเสนา</h4>
                                    <p>เมื่อสมเด็จพระรามาธิบดีที่ 1 (พระเจ้าอู่ทอง) สถาปนากรุงศรีอยุธยา ได้แบ่งการปกครองออกเป็น 4 แขวง ได้แก่ แขวงขุนนคร แขวงขุนนครอุไทย <strong>แขวงขุนเสนา</strong> และแขวงรอบกรุง อำเภอเสนาเป็นส่วนหนึ่งของแขวงขุนเสนาอันเป็นชุมชนหนาแน่นมาช้านาน</p>
                                </div>
                            </li>
                            <li>
                                <span class="history-tl-year">พ.ศ. 2438</span>
                                <div class="history-tl-body">
                                    <h4>ปฏิรูปมณฑลเทศาภิบาล — แยกแขวงเสนาใหญ่และเสนากลาง</h4>
                                    <p>ในรัชสมัยรัชกาลที่ 5 สมเด็จฯ กรมพระยาดำรงราชานุภาพทรงจัดตั้งมณฑลกรุงเก่า (มณฑลอยุธยา) แบ่งแขวงเสนาใหญ่ตอนเหนือเป็น อ.ผักไห่ ตอนใต้เป็น <strong>อำเภอเสนากลาง (อำเภอเสนาในปัจจุบัน)</strong> ส่วนแขวงเสนาน้อยแบ่งเป็น อ.บางบาล และ อ.บางไทร แรกตั้งมี 28 ตำบล</p>
                                </div>
                            </li>
                            <li>
                                <span class="history-tl-year">พ.ศ. 2447–2449</span>
                                <div class="history-tl-body">
                                    <h4>เสด็จประพาสต้นรัชกาลที่ 5 และย้ายที่ว่าการอำเภอเสนา</h4>
                                    <p>วันที่ 7 สิงหาคม พ.ศ. 2447 พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัวเสด็จประพาสต้นแวะพักเสวยพระกระยาหาร ณ บ้านนายช้าง คชาธาน (หมื่นปฏิพัทธภูวนาถ) ต.บ้านหลวง/หัวเวียง และต่อมาในปี พ.ศ. 2449 ได้ย้ายที่ว่าการอำเภอเสนาจากริมคลองปลายนามาตั้ง ณ ที่ดินวัดบ้านแพน ริมฝั่งขวาแม่น้ำน้อย</p>
                                </div>
                            </li>
                            <li>
                                <span class="history-tl-year">พ.ศ. 2480–2530</span>
                                <div class="history-tl-body">
                                    <h4>เทศบาลเมืองเสนาและเขตการปกครองปัจจุบัน</h4>
                                    <p>ประกาศจัดตั้งเทศบาลเมืองเสนาเมื่อ 14 มีนาคม พ.ศ. 2480 และต่อมาก่อสร้างอาคารที่ว่าการอำเภอเสนาหลังใหม่ (ตึก 2 ชั้น) แล้วเสร็จในเดือนตุลาคม พ.ศ. 2530 ปัจจุบันอำเภอเสนาแบ่งเขตการปกครองออกเป็น <strong>17 ตำบล</strong> พร้อมเครือข่าย ศกร.ระดับตำบลครอบคลุมทุกพื้นที่</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                    <aside class="history-district-map-card">
                        <figure>
                            <img
                                src="<?= e($historyImgBase . 'sena-district-map.gif') ?>"
                                alt="แผนที่เขตการปกครองอำเภอเสนา จังหวัดพระนครศรีอยุธยา"
                                width="780"
                                height="750"
                                fetchpriority="low"
                                loading="lazy"
                                data-lightbox-image
                                data-lightbox-caption="แผนที่เขตการปกครองอำเภอเสนา จังหวัดพระนครศรีอยุธยา ทั้ง 17 ตำบล"
                            >
                            <figcaption>
                                <strong>แผนที่อำเภอเสนา (17 ตำบล)</strong>
                                <span>คลิกเพื่อขยายแผนที่ขนาดใหญ่ · <a href="<?= BASE_URL ?>/subdistricts.php">ดูทำเนียบ ศกร.ระดับตำบล →</a></span>
                            </figcaption>
                        </figure>
                    </aside>
                </div>
            </div>
        </section>

        <?php
        $extraAdminHtml = sanitizeRichContent((string)($page['content'] ?? ''));
        if ($extraAdminHtml !== ''):
        ?>
        <article class="basic-info-article" style="margin-top:24px;">
            <div class="basic-info-rich rich-content"><?= $extraAdminHtml ?></div>
        </article>
        <?php endif; ?>

        <footer class="history-source-footer">
            <div class="history-source-copy">
                <i data-lucide="book-marked" style="width:18px;height:18px" aria-hidden="true"></i>
                <div>
                    <strong>แหล่งอ้างอิงข้อมูลและภาพประกอบประวัติศาสตร์</strong>
                    <p>ห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา จังหวัดพระนครศรีอยุธยา (library3122.blogspot.com)</p>
                </div>
            </div>
            <div class="history-source-links">
                <a href="https://library3122.blogspot.com/p/3-2540-2-2-3159000-2541-1-2734920-2-1.html" target="_blank" rel="noopener noreferrer">ความเป็นมา</a>
                <a href="https://library3122.blogspot.com/p/blog-page_1064.html" target="_blank" rel="noopener noreferrer">ตำนานบ้านแพน</a>
                <a href="https://library3122.blogspot.com/p/blog-page_07.html" target="_blank" rel="noopener noreferrer">หลวงพ่อปาน วัดบางนมโค</a>
                <a href="<?= BASE_URL ?>/subdistricts.php" class="is-primary">ทำเนียบ ศกร. 17 ตำบล →</a>
            </div>
        </footer>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('senaHistoryShowcase');
    if (!root) return;

    const tabs = Array.from(root.querySelectorAll('[role="tab"][data-history-tab]'));
    const panels = Array.from(root.querySelectorAll('[role="tabpanel"][data-history-panel]'));
    if (!tabs.length || !panels.length) return;

    const activateTab = (tabKey, opts = {}) => {
        const { focus = false, updateHash = false } = opts;
        let selectedTab = null;

        tabs.forEach((tab) => {
            const active = tab.dataset.historyTab === tabKey;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            if (active) selectedTab = tab;
        });

        panels.forEach((panel) => {
            const active = panel.dataset.historyPanel === tabKey;
            if (active) {
                panel.removeAttribute('hidden');
            } else {
                panel.setAttribute('hidden', 'until-found');
            }
        });

        if (selectedTab) {
            if (focus) selectedTab.focus();
            try {
                selectedTab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            } catch (err) {
                // Ignore unsupported scrollIntoView options
            }
        }

        if (updateHash && window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', '#history-' + tabKey);
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            activateTab(tab.dataset.historyTab, { updateHash: true });
        });

        tab.addEventListener('keydown', (event) => {
            let nextIndex = null;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = tabs.length - 1;
            if (nextIndex === null) return;
            event.preventDefault();
            activateTab(tabs[nextIndex].dataset.historyTab, { focus: true, updateHash: true });
        });
    });

    // Keep native Find-in-Page synced when hidden="until-found" reveals a panel
    panels.forEach((panel) => {
        panel.addEventListener('beforematch', () => {
            if (panel.dataset.historyPanel) {
                activateTab(panel.dataset.historyPanel);
            }
        });
    });

    // Support direct URL hash deep-links (#history-banphaen, #history-lppan, #history-district)
    const hash = (window.location.hash || '').replace(/^#history-/, '').trim();
    if (hash && tabs.some((t) => t.dataset.historyTab === hash)) {
        activateTab(hash);
    }

    // Search filter inside 137-donor archive
    const donorInput = document.getElementById('historyDonorSearch');
    const donorItems = Array.from(document.querySelectorAll('#historyDonorGrid li'));
    if (donorInput && donorItems.length) {
        donorInput.addEventListener('input', () => {
            const q = donorInput.value.trim().toLowerCase();
            donorItems.forEach((li) => {
                const name = (li.dataset.donorName || li.textContent || '').toLowerCase();
                li.hidden = q !== '' && !name.includes(q);
            });
        });
    }
});
</script>
