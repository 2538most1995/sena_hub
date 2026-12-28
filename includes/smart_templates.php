<?php
require_once __DIR__.'/smart_sidebar_left.php';
require_once __DIR__.'/smart_sidebar_right.php';

function smartSidebarTemplates(): array
{
    $left = array_map(static fn(array $item): array => $item + ['side'=>'left'],smartLeftSidebarTemplates());
    $right = array_map(static fn(array $item): array => $item + ['side'=>'right'],smartRightSidebarTemplates());
    return $left + $right + [
        'indigo-navigation' => [
            'label'=>'เมนูไล่สีอินดิโก้', 'description'=>'หัวแถบไล่สี กลุ่มเมนูสีอ่อน และลูกศรบอกทาง',
            'accent'=>'#4133a8', 'surface'=>'#ffffff', 'ink'=>'#27264a',
        ],
        'ocean-directory' => [
            'label'=>'สารบัญโทนน้ำเงิน', 'description'=>'เส้นนำสายตาและรายการคั่นเส้นสำหรับหมวดหมู่ยาว',
            'accent'=>'#174b82', 'surface'=>'#f8fbff', 'ink'=>'#1c344d',
        ],
        'forest-services' => [
            'label'=>'ศูนย์บริการสีเขียว', 'description'=>'กรอบไอคอนและปุ่มลิงก์ขนาดใหญ่สำหรับบริการที่ใช้บ่อย',
            'accent'=>'#145e46', 'surface'=>'#f6fcf8', 'ink'=>'#193a2d',
        ],
        'plum-profile' => [
            'label'=>'ทำเนียบบุคลากรโทนพลัม', 'description'=>'หัวการ์ดกึ่งกลางและภาพผู้บริหารทรงกลม',
            'accent'=>'#693d78', 'surface'=>'#fdf8ff', 'ink'=>'#38243c',
        ],
        'gold-heritage' => [
            'label'=>'ทางการขอบทอง', 'description'=>'กรอบมุมเหลี่ยม เส้นขอบคู่ และพื้นสีงาช้าง',
            'accent'=>'#795412', 'surface'=>'#fffaf0', 'ink'=>'#40331c',
        ],
        'slate-compact' => [
            'label'=>'รายการกระชับ', 'description'=>'ระยะห่างน้อยลง เหมาะกับเมนูที่มีหลายรายการ',
            'accent'=>'#3e5164', 'surface'=>'#f7f9fb', 'ink'=>'#253240',
        ],
        'midnight' => [
            'label'=>'มิดไนต์', 'description'=>'การ์ดพื้นเข้มและข้อความสีอ่อนสำหรับแถบข้าง',
            'accent'=>'#b9d5ff', 'surface'=>'#15243a', 'ink'=>'#f0f5ff',
        ],
        'tiled-shortcuts' => [
            'label'=>'ทางลัดแบบไทล์', 'description'=>'ลิงก์รูปภาพเป็นช่องไทล์และหมวดข่าวเป็นป้าย',
            'accent'=>'#0c6268', 'surface'=>'#f6fcfd', 'ink'=>'#183d44',
        ],
        'rose-community' => [
            'label'=>'ชุมชนโทนโรส', 'description'=>'การ์ดมุมโค้ง ช่องเมนูแบบแคปซูล และภาพผู้บริหารทรงสี่เหลี่ยมมน',
            'accent'=>'#8c355b', 'surface'=>'#fff8fb', 'ink'=>'#482638',
        ],
        'paper-outline' => [
            'label'=>'เส้นกรอบอ่านง่าย', 'description'=>'พื้นขาวและเส้นกรอบเข้มสำหรับหน้าเอกสารและข้อมูลอ้างอิง',
            'accent'=>'#252a31', 'surface'=>'#ffffff', 'ink'=>'#242830',
        ],
    ];
}

function smartSidebarReferences(): array
{
    // Each source is one 1672 × 941 design showing both reference regions.
    $sources = [
        [1,'l06','r02',[0,0,370,941],[1166,90,486,845]],
        [2,'l02','r04',[0,0,394,941],[1120,74,542,865]],
        [3,'l03','r07',[14,82,350,848],[1167,81,499,848]],
        [4,'l08','r08',[11,70,355,860],[1152,88,504,814]],
        [5,'l04','r10',[47,82,374,844],[1216,86,412,836]],
        [6,'l09','r06',[7,62,348,876],[1180,70,486,853]],
        [7,'l07','r05',[15,96,420,818],[1150,96,514,823]],
        [8,'l10','r09',[2,92,369,844],[1221,108,439,822]],
        [9,'l05','r03',[63,79,412,856],[1144,86,477,834]],
        [10,'l01','r01',[32,107,307,789],[1184,95,459,807]],
    ];
    $references = [];
    foreach ($sources as [$file,$left,$right,$leftCrop,$rightCrop]) {
        $url = assetUrl('admin/img/sidebar-references/'.$file.'.webp');
        foreach ([$left=>$leftCrop,$right=>$rightCrop] as $template=>[$x,$y,$width,$height]) {
            $references[$template] = ['url'=>$url,'width'=>1672/$width,'x'=>$x/1672,'y'=>$y/941,'ratio'=>$width/$height];
        }
    }
    return $references;
}

function smartSidebarSuggestedWidgets(): array
{
    return [
        'l01'=>['home_nav','sidebar_subdistricts','sidebar_contact'],
        'l02'=>['home_nav','sidebar_subdistricts'],
        'l03'=>['home_nav','sidebar_subdistricts'],
        'l04'=>['home_nav','sidebar_subdistricts','sidebar_contact'],
        'l05'=>['home_nav','sidebar_subdistricts','sidebar_latest'],
        'l06'=>['home_nav','sidebar_subdistricts'],
        'l07'=>['home_nav','sidebar_subdistricts','sidebar_contact'],
        'l08'=>['home_nav','sidebar_subdistricts','sidebar_carousel'],
        'l09'=>['sidebar_learners','home_nav','sidebar_subdistricts','sidebar_contact'],
        'l10'=>['home_nav','sidebar_subdistricts','sidebar_carousel'],
        'r01'=>['home_executives','home_categories','home_quick_links','sidebar_visits'],
        'r02'=>['home_executives','home_categories','home_quick_links','sidebar_calendar','sidebar_visits'],
        'r03'=>['home_executives','home_categories','home_quick_links','sidebar_visits'],
        'r04'=>['home_executives','home_categories','sidebar_calendar','home_quick_links','sidebar_learners'],
        'r05'=>['home_executives','home_quick_links','sidebar_latest','home_categories'],
        'r06'=>['home_executives','sidebar_calendar','home_categories','home_quick_links','sidebar_learners'],
        'r07'=>['sidebar_learners','home_executives','sidebar_latest','home_quick_links'],
        'r08'=>['home_executives','sidebar_latest','home_quick_links','sidebar_visits'],
        'r09'=>['home_executives','home_categories','home_quick_links','sidebar_learners'],
        'r10'=>['home_executives','home_categories','home_quick_links','sidebar_visits'],
    ];
}

function smartBuilderTemplates(): array
{
    $block = static fn(string $type, array $props = []): array => ['type' => $type, 'props' => $props];
    $column = static fn(array $blocks): array => ['type' => 'column', 'children' => $blocks];
    $grid = static fn(array ...$columns): array => [
        'type' => 'grid',
        'columns' => count($columns),
        'children' => array_map($column, $columns),
    ];
    $section = static fn(array ...$layouts): array => [
        'type' => 'section',
        'children' => [['type' => 'container', 'children' => $layouts]],
    ];

    return [
        'news' => [
            'label' => 'ศูนย์ข่าวและจดหมายข่าว',
            'description' => 'ข่าวประชาสัมพันธ์ล่าสุด ตามด้วยจดหมายข่าวและบทความจากคลังเว็บไซต์',
            'nodes' => [$section($column([$block('news')]), $grid([$block('newsletters')], [$block('articles')]))],
        ],
        'agency' => [
            'label' => 'ข้อมูลหน่วยงานและบุคลากร',
            'description' => 'แนะนำหน่วยงาน พร้อมรายชื่อผู้บริหารและบุคลากร',
            'nodes' => [
                $section($column([$block('organization', ['url' => '/contact.php', 'label' => 'ติดต่อหน่วยงาน'])])),
                $section($column([$block('executives'), $block('personnel')])),
            ],
        ],
        'services' => [
            'label' => 'ศูนย์บริการและเอกสาร',
            'description' => 'ลิงก์ติดต่อและแจ้งเรื่อง พร้อมรายการเอกสารที่เผยแพร่แล้ว',
            'nodes' => [$section(
                $column([$block('services', ['items' => 'ติดต่อและแจ้งเรื่อง | /contact.php'])]),
                $column([$block('downloads')])
            )],
        ],
        'learning' => [
            'label' => 'การเรียนรู้ในพื้นที่',
            'description' => 'รวมหลักสูตร แหล่งเรียนรู้ และศูนย์การเรียนรู้ระดับตำบลตามข้อมูลที่บันทึกไว้',
            'nodes' => [$section(
                $column([$block('courses')]),
                $grid([$block('learning_centers')], [$block('learning_resources')])
            )],
        ],
        'reports' => [
            'label' => 'แผนงานและผลการดำเนินงาน',
            'description' => 'รายการโครงการควบคู่รายงานผล พร้อมหมวดงบประมาณ',
            'nodes' => [$section($grid([$block('projects'), $block('budget')], [$block('reports')]))],
        ],
        'transparency' => [
            'label' => 'ข้อมูลเปิดและความโปร่งใส',
            'description' => 'แสดง OIT ข้อมูลเปิด งบประมาณ และการจัดซื้อจัดจ้าง',
            'nodes' => [$section(
                $grid([$block('oit'), $block('open_data')], [$block('budget'), $block('procurement')])
            )],
        ],
    ];
}
