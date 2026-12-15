<?php

function smartLeftSidebarTemplates(): array {
    return [
        'l01'=>[
            'label'=>'Minimal Enterprise','description'=>'เมนูเส้นเรียบ แบ่งกลุ่มด้วยเส้นคั่นและแถบกำกับหน้าปัจจุบัน',
            'accent'=>'#381583','surface'=>'#ffffff','ink'=>'#15182e',
        ],
        'l02'=>[
            'label'=>'Modern Accordion','description'=>'พับเมนูได้หลายระดับ แสดงจำนวนลิงก์ และจำหมวดที่เปิด',
            'accent'=>'#59129b','surface'=>'#f9f5ff','ink'=>'#1c153b',
        ],
        'l03'=>[
            'label'=>'Dual Navigation Rail','description'=>'แถบไอคอนแนวตั้งควบคู่กับรายการย่อย ย่อกล่องเมนูได้',
            'accent'=>'#5126bb','surface'=>'#fcfcff','ink'=>'#151935',
        ],
        'l04'=>[
            'label'=>'Modular Navigation Cards','description'=>'แยกแต่ละหมวดเป็นการ์ด มีไอคอนและสรุปเมนูย่อย',
            'accent'=>'#4222c9','surface'=>'#f4f5fe','ink'=>'#16163e',
        ],
        'l05'=>[
            'label'=>'Application Launcher','description'=>'ทางลัดแบบไอคอนกริด ค้นหาและปักหมุดเมนูโปรดได้',
            'accent'=>'#4c128f','surface'=>'#fbf7ff','ink'=>'#20123e',
        ],
        'l06'=>[
            'label'=>'Glass Floating Sidebar','description'=>'แสดงชื่อหน่วยงานและกลุ่มเมนูลอยตัวบนพื้นกระจก',
            'accent'=>'#4720c7','surface'=>'#efedff','ink'=>'#1b1747',
        ],
        'l07'=>[
            'label'=>'Tabbed Navigation','description'=>'สลับหมวดเมนูด้วยแท็บและเปิดดูเมนูย่อยเฉพาะหมวดนั้น',
            'accent'=>'#4e21ab','surface'=>'#fcfaff','ink'=>'#20183b',
        ],
        'l08'=>[
            'label'=>'Thai Contemporary','description'=>'อัตลักษณ์หน่วยงานและเส้นทองประดับกรอบเมนูแบบไทยร่วมสมัย',
            'accent'=>'#65114f','surface'=>'#fffaf2','ink'=>'#301531',
        ],
        'l09'=>[
            'label'=>'Smart Navigation Dashboard','description'=>'อัตลักษณ์หน่วยงาน หมวดเมนู และข้อมูลสรุปแบบแดชบอร์ด',
            'accent'=>'#3820bc','surface'=>'#f7f7ff','ink'=>'#15143b',
        ],
        'l10'=>[
            'label'=>'Searchable Tree Navigation','description'=>'ค้นหาในผังเมนูหลายชั้น พร้อมเส้นนำสายตาและปุ่มขยายทั้งหมด',
            'accent'=>'#61214f','surface'=>'#fff9f3','ink'=>'#321737',
        ],
    ];
}

/** Reuse the current agency branding managed in the site settings. */
function smartLeftSidebarExtras(string $template, bool $editing, array $children = []): string {
    if (!in_array($template,['l02','l04','l05','l06','l08','l09','l10'],true)) return '';
    $settings = getSettings(['site_name','site_name_en','site_logo']);
    $name = trim((string)($settings['site_name'] ?? ''));
    $english = trim((string)($settings['site_name_en'] ?? ''));
    $logo = normalizeRichContentUrl((string)($settings['site_logo'] ?? ''));
    if ($name === '' && $english === '' && $logo === '') return '';
    $identity = $logo === '' ? ''
        : '<img class="smc-left-identity-logo" src="'.e($logo).'" alt="" width="50" height="50" decoding="async">';
    if ($name !== '') $identity .= '<strong>'.e($name).'</strong>';
    if ($english !== '') $identity .= '<small lang="en">'.e($english).'</small>';
    $identity = '<span class="smc-left-identity-copy">'.$identity.'</span>';
    $output = '<div class="smc-left-identity">'.($editing ? $identity : '<a href="'.e(BASE_URL.'/').'">'.$identity.'</a>').'</div>';
    if ($template !== 'l09' || smartLeftHasWidget($children,['sidebar_learners','sidebar_visits','statistic'])) return $output;
    $stats = getQuickStatsConfig();
    if (empty($stats['enabled']) || empty($stats['cards'])) return $output;
    $output .= '<dl class="smc-left-overview">';
    foreach (array_slice($stats['cards'],0,3) as $stat) {
        $output .= '<div><dt><i data-lucide="'.e($stat['icon']).'" aria-hidden="true"></i>'.e($stat['label']).'</dt>'
            .'<dd>'.e($stat['display_value']).'</dd></div>';
    }
    return $output.'</dl>';
}

function smartLeftHasWidget(array $nodes, array $types): bool {
    foreach ($nodes as $node) {
        if (in_array($node['type'] ?? '',$types,true) || smartLeftHasWidget($node['children'] ?? [],$types)) return true;
    }
    return false;
}

function smartLeftSidebarAfter(string $template, bool $editing, array $children): string {
    $output = '';
    if (in_array($template,['l05','l08','l09','l10'],true)
        && !smartLeftHasWidget($children,['sidebar_carousel','sidebar_latest','sidebar_announcements','news','banner','feature'])) {
        $banner = getActiveBanners()[0] ?? null;
        $image = normalizeRichContentUrl((string)($banner['image'] ?? ''));
        if ($image !== '') {
            $title = trim((string)($banner['title'] ?? ''));
            $url = smartSidebarHref((string)($banner['link'] ?? ''));
            $body = '<img src="'.e($image).'" alt="'.e($title ?: 'ภาพประชาสัมพันธ์ของหน่วยงาน').'" loading="lazy" decoding="async">';
            if ($title !== '') $body .= '<strong>'.e($title).'</strong>';
            $output .= '<section class="smc-left-feature" aria-label="เรื่องเด่น">'
                .'<h2><i data-lucide="megaphone" aria-hidden="true"></i>เรื่องเด่น</h2>'
                .($url === '' ? $body : '<a href="'.e($url).'">'.$body.'</a>').'</section>';
        }
    }
    if (in_array($template,['l02','l03','l05','l09'],true) && !smartLeftHasWidget($children,['home_quick_links','services'])) {
        $links = '';
        foreach (array_slice(getQuickLinks(),0,$template === 'l09' ? 5 : 3) as $item) {
            $rawUrl = (string)($item['url'] ?? '');
            $url = smartSidebarHref($rawUrl);
            if ($url === '' || $url === '#') continue;
            $name = (string)($item['title'] ?? '');
            $icon = normalizeLucideIconName($item['icon'] ?? '','link');
            $links .= '<a href="'.e($url).'"'.(preg_match('~^https?://~i',$rawUrl) ? ' target="_blank" rel="noopener noreferrer"' : '').'>'
                .'<i data-lucide="'.e($icon).'" aria-hidden="true"></i><span>'.e($name).'</span></a>';
        }
        if ($links !== '') {
            $output .= '<section class="smc-left-service-dock"><h2><i data-lucide="zap" aria-hidden="true"></i>บริการด่วน</h2>'
                .'<div>'.$links.'</div></section>';
        }
    }
    if (in_array($template,['l01','l04','l07','l09'],true) && !smartLeftHasWidget($children,['sidebar_contact','contacts','feedback'])) {
        $settings = getSettings(['phone']);
        $phone = preg_replace('/[^0-9+]/','',(string)($settings['phone'] ?? ''));
        $help = e(buildAppUrl('contact.php'));
        if ($template === 'l07') {
            $output .= '<section class="smc-left-help">'
                .'<h2><i data-lucide="headphones" aria-hidden="true"></i>ศูนย์ช่วยเหลือและสนับสนุน</h2>'
                .'<div class="smc-left-help-actions"><a href="'.$help.'">สอบถามเจ้าหน้าที่</a>'
                .($phone !== '' ? '<a href="tel:'.e($phone).'">โทรติดต่อ</a>' : '').'</div></section>';
        } else {
            $output .= '<a class="smc-left-help" href="'.$help.'"><i data-lucide="headphones" aria-hidden="true"></i>'
                .'<span><strong>สอบถาม / ขอรับบริการ</strong><small>ติดต่อและขอข้อมูลจากหน่วยงาน</small></span>'
                .'<i data-lucide="chevron-right" aria-hidden="true"></i></a>';
        }
    }
    return $output;
}
