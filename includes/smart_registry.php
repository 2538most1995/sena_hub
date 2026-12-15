<?php
require_once __DIR__.'/smart_home_sidebars.php';

function smartField(string $label, string $type = 'text', mixed $default = '', array $choices = []): array {
    return compact('label', 'type', 'default', 'choices');
}

function smartRegistry(): array {
    static $registry;
    if ($registry !== null) return $registry;

    $title = ['title' => smartField('หัวข้อ')];
    $text = ['text' => smartField('ข้อความ', 'textarea')];
    $image = ['image' => smartField('URL รูปภาพ', 'url'), 'alt' => smartField('ข้อความบรรยายรูป')];
    $link = ['url' => smartField('ลิงก์', 'url'), 'label' => smartField('ข้อความลิงก์', 'text', 'ดูรายละเอียด')];
    $sources = ['manual'=>'กรอกเอง','news'=>'ข่าวรวมเว็บไซต์และ Facebook','facebook'=>'Facebook','newsletters'=>'จดหมายข่าว',
        'articles'=>'บทความ','executives'=>'ผู้บริหาร','downloads'=>'เอกสาร','reports'=>'รายงานผล','custom'=>'ประเภทเนื้อหาเพิ่มเติม','api'=>'API ที่ตั้งค่าไว้'];
    $collection = [
        'source' => smartField('แหล่งข้อมูล', 'select', 'manual', $sources),
        'type' => smartField('รหัสประเภทข้อมูลหรือแหล่ง API'),
        'category' => smartField('หมวดหมู่ (ข่าวใช้รหัสหมวด)'),
        'year' => smartField('ปีงบประมาณ'),
        'sort' => smartField('ลำดับรายการ', 'select', 'newest', ['newest'=>'ใหม่ก่อน','oldest'=>'เก่าก่อน']),
        'limit' => smartField('รายการต่อหน้า', 'number', 6),
        'items' => smartField('กรอกเอง หนึ่งรายการต่อบรรทัด ใช้ ชื่อ | ลิงก์ | คำอธิบาย', 'textarea'),
        'fallback' => smartField('ข้อความเมื่อไม่มีข้อมูล', 'text', 'ยังไม่มีรายการ'),
    ];
    $entries = [
        'Layout' => [
            'section'=>['ส่วนของหน้า','wrapper',['column','container']],
            'container'=>['กรอบเนื้อหา','wrapper',['row','grid','column']],
            'row'=>['แถว','wrapper',['column']],
            'grid'=>['ตารางจัดวาง','wrapper',['column']],
            'column'=>['คอลัมน์','wrapper',['container','row','grid','*']],
            'divider'=>['เส้นแบ่ง','divider'], 'spacer'=>['ช่องว่าง','spacer'],
        ],
        'Basic Content' => [
            'heading'=>['หัวเรื่อง','heading',$title+['level'=>smartField('ระดับหัวเรื่อง','select','h2',['h1'=>'H1','h2'=>'H2','h3'=>'H3','h4'=>'H4'])]],
            'paragraph'=>['ย่อหน้า','text',$text], 'rich_text'=>['เนื้อหาจัดรูปแบบ','rich',$text],
            'image'=>['รูปภาพ','image',$image], 'button'=>['ปุ่ม','button',$link], 'link'=>['ลิงก์ข้อความ','link',$link],
            'quote'=>['ข้อความอ้างอิง','quote',$text], 'callout'=>['ข้อความเน้น','panel',$title+$text],
            'list'=>['รายการหัวข้อ','list',$title+$collection], 'table'=>['ตารางข้อมูล','table',$title+['items'=>smartField('หัวตารางบรรทัดแรก คั่นคอลัมน์ด้วย |','textarea')]],
            'accordion'=>['หัวข้อพับได้','accordion',$title+$text], 'statistic'=>['ตัวเลขสรุป','statistic',$title+$text],
        ],
        'Banner' => [
            'hero'=>['หัวหน้าเว็บ','hero',$title+$text+$image+$link], 'banner'=>['แบนเนอร์ภาพ','hero',$title+$text+$image+$link],
            'campaign'=>['แคมเปญ','hero',$title+$text+$image+$link], 'notice'=>['ประกาศสำคัญ','panel',$title+$text+$link],
            'feature'=>['เรื่องเด่น','hero',$title+$text+$image+$link],
        ],
        'News & Media' => [
            'news'=>['ข่าวประชาสัมพันธ์','cards','news'], 'facebook_news'=>['ข่าวจากเพจ','cards','facebook'],
            'newsletters'=>['จดหมายข่าว','list','newsletters'], 'articles'=>['บทความ','cards','articles'],
            'gallery'=>['แกลเลอรี','gallery',$title+['items'=>smartField('หนึ่งภาพต่อบรรทัด ใช้ URL | คำบรรยายภาพ','textarea')]],
            'video'=>['วิดีโอ','video',$title+['url'=>smartField('ลิงก์ YouTube, Google Drive หรือ Vimeo','url')]],
            'documents'=>['เอกสารเผยแพร่','list','downloads'],
            'calendar'=>['ปฏิทินกิจกรรม','calendar',$title+['url'=>smartField('URL ฝัง Google Calendar','url')]],
        ],
        'Government Information' => [
            'executives'=>['ผู้บริหาร','cards','executives'], 'personnel'=>['บุคลากร','cards','custom'],
            'learning_centers'=>['ศูนย์การเรียนรู้ระดับตำบล','cards','custom'], 'courses'=>['หลักสูตร','cards','custom'],
            'projects'=>['โครงการ','cards','custom'], 'learning_resources'=>['แหล่งเรียนรู้','cards','custom'],
            'reports'=>['รายงานผลการดำเนินงาน','list','reports'], 'organization'=>['ข้อมูลหน่วยงาน','panel',$title+$text+$link],
            'contacts'=>['ติดต่อหน่วยงาน','panel',$title+$text+$link], 'map'=>['แผนที่ Google','map',$title+['url'=>smartField('URL ฝัง Google Maps','url')]],
        ],
        'E-Service' => [
            'enrollment'=>['รับสมัครนักศึกษา','panel',$title+$text+$link], 'services'=>['บริการออนไลน์','cards','manual'],
            'downloads'=>['ดาวน์โหลดเอกสาร','list','downloads'], 'service_guide'=>['คู่มือบริการ','list','manual'],
            'appointment'=>['นัดหมาย','panel',$title+$text+$link], 'service_status'=>['ติดตามสถานะบริการ','panel',$title+$text+$link],
        ],
        'Transparency' => [
            'procurement'=>['จัดซื้อจัดจ้าง','list','custom'], 'budget'=>['งบประมาณ','list','custom'],
            'open_data'=>['ข้อมูลเปิด','list','custom'], 'ita'=>['ผลประเมิน ITA','list','custom'], 'oit'=>['ข้อมูล OIT','list','custom'],
            'privacy'=>['ประกาศความเป็นส่วนตัว','panel',$title+$text+$link],
        ],
        'Public Participation' => [
            'feedback'=>['รับฟังความคิดเห็น','panel',$title+$text+$link], 'survey'=>['แบบสำรวจ','panel',$title+$text+$link],
            'consultation'=>['รับฟังร่างข้อเสนอ','panel',$title+$text+$link], 'faq'=>['คำถามพบบ่อย','accordion',$title+$text],
            'social_links'=>['ช่องทางสังคมออนไลน์','list','manual'],
        ],
    ];
    $registry = [];
    foreach ($entries as $group => $definitions) {
        foreach ($definitions as $type => $definition) {
            [$label, $renderer, $config] = $definition + [2 => null];
            $children = $renderer === 'wrapper' ? $config : [];
            $fields = is_array($config) && $renderer !== 'wrapper' ? $config : [];
            if (is_string($config)) {
                $fields = $title + $collection;
                $fields['source']['default'] = $config;
                if ($config === 'custom') $fields['type']['default'] = str_replace('_', '-', $type);
            }
            if (isset($fields['title'])) $fields['title']['default'] = $label;
            if (!in_array($renderer, ['wrapper','divider','spacer'], true)) {
                $fields += smartTypographyFields('ตามหน้า');
            }
            if ($type === 'news') {
                $fields['template'] = smartField('เทมเพลตข่าว', 'select', '', [''=>'ตามเว็บไซต์','builder-grid'=>'กริดตาม Breakpoint']
                    + array_map(static fn(array $item) => $item['label'],homeNewsTemplates()));
            }
            $registry[$type] = compact('group', 'label', 'renderer', 'children', 'fields');
        }
    }
    $registry['legacy_section'] = ['group'=>'Layout','label'=>'Section ที่นำเข้าจากหน้าเดิม','renderer'=>'legacy','children'=>[],
        'fields'=>['sectionId'=>smartField('Section', 'internal', 0)]];
    $registry['global_component'] = ['group'=>'Layout','label'=>'องค์ประกอบส่วนกลาง','renderer'=>'global','children'=>[],
        'fields'=>['reference'=>smartField('รหัสองค์ประกอบ','internal',0)]];
    $kicker = ['kicker'=>smartField('คำโปรยเหนือหัวเรื่อง')];
    $highlights = ['items'=>smartField('ประเด็นสำคัญ หนึ่งรายการต่อบรรทัด','textarea')];
    $managed = [
        'basic_cover'=>['หัวหน้าข้อมูลพื้นฐาน',$title+$text+$kicker],
        'basic_image'=>['ภาพประกอบข้อมูลพื้นฐาน',$image],
        'basic_summary'=>['สรุปข้อมูลพื้นฐาน',$title+$text],
        'basic_highlights'=>['ประเด็นสำคัญ',$highlights],
        'basic_article'=>['เนื้อหาข้อมูลพื้นฐาน',['text'=>smartField('เนื้อหา HTML','textarea')+['limit'=>100000]]],
        'report_cover'=>['หัวหน้ารายงาน',$title+$text+$kicker],
        'report_intro'=>['บทนำรายงาน',$title+$image+$highlights],
        'report_listing'=>['รายการรายงานผล',$title+$text],
        'custom_cover'=>['หัวหน้าเว็บไซต์',$title+$text],
        'custom_section'=>['ส่วนเนื้อหาเดิม',['sourceId'=>smartField('รหัสเนื้อหาเดิม','internal',0)]
            +$title+['subtitle'=>smartField('คำโปรย','textarea')]],
    ];
    foreach ($managed as $type=>[$label,$fields]) {
        $registry[$type] = ['group'=>'เนื้อหาหน้านี้','label'=>$label,'renderer'=>'managed-page-part','children'=>[],
            'fields'=>$fields,'insertable'=>false];
    }
    $registry += smartSidebarRegistry();
    return $registry;
}

function smartTypographyFields(string $inherit = 'ตามเว็บไซต์'): array {
    return [
        'font'=>smartField('แบบอักษร', 'select', '', [''=>$inherit,'Anuphan'=>'Anuphan','IBM Plex Sans Thai'=>'IBM Plex Sans Thai']),
        'fontScale'=>smartField('ขนาดตัวอักษร (%) · '.$inherit, 'scale', ''),
        'textColor'=>smartField('สีตัวอักษร · '.$inherit, 'color', ''),
    ];
}

function smartFontStack(mixed $font): string {
    return match ($font) {
        'Anuphan' => "'Anuphan Variable', 'Segoe UI', sans-serif",
        'IBM Plex Sans Thai' => "'IBM Plex Sans Thai', 'Segoe UI', sans-serif",
        default => '',
    };
}

function smartThemeFields(): array {
    return smartTypographyFields() + [
        'accent'=>smartField('สีประจำหน้า', 'color', ''),
        'layout'=>smartField('ความกว้างเนื้อหา','select','',[''=>'ตามหน้าเดิม','boxed'=>'มีกรอบ','full'=>'เต็มพื้นที่ที่จัดไว้']),
        'spacing'=>smartField('ระยะห่าง', 'select', '', [''=>'ตามเว็บไซต์','compact'=>'กระชับ','regular'=>'มาตรฐาน','wide'=>'กว้าง']),
        'radius'=>smartField('มุมการ์ดและปุ่ม', 'select', '', [''=>'ตามเว็บไซต์','square'=>'เหลี่ยม','round'=>'มน']),
        'seoTitle'=>smartField('ชื่อหน้าในผลการค้นหา'),
        'description'=>smartField('คำอธิบายหน้าในผลการค้นหา'),
    ];
}
