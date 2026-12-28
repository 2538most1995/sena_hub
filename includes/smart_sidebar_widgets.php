<?php

function smartSidebarWidgetRegistry(): array {
    $limit = ['limit'=>smartField('จำนวนรายการ','number',4),'category'=>smartField('รหัสหมวดหมู่ (ไม่ระบุจะแสดงทั้งหมด)')];
    $widgets = [
        'sidebar_latest'=>['ข่าวล่าสุด',$limit],
        'sidebar_popular'=>['ข่าวยอดนิยม',$limit],
        'sidebar_announcements'=>['ประกาศประชาสัมพันธ์',$limit],
        'sidebar_calendar'=>['ปฏิทินกิจกรรม',['url'=>smartField('URL ฝัง Google Calendar','url')]],
        'sidebar_visits'=>['สถิติการเข้าชมเว็บไซต์',[]],
        'sidebar_learners'=>['สถิติการเรียนรู้',['type'=>smartField('รหัสชุดข้อมูล CMS','text','learner-statistics'),
            'year'=>smartField('ปีงบประมาณ (เว้นว่างเพื่อใช้ปีล่าสุด)')]],
        'sidebar_carousel'=>['ภาพและแบนเนอร์แบบสไลด์',['limit'=>smartField('จำนวนภาพ','number',4)]],
        'sidebar_contact'=>['ช่องทางติดต่อ',[]],
        'sidebar_subdistricts'=>['ศกร.ระดับตำบล (17 ตำบล)',['limit'=>smartField('จำนวนตำบลที่แสดง','number',17)]],
        'sidebar_qr'=>['คิวอาร์โค้ด',['image'=>smartField('URL ภาพคิวอาร์โค้ดจากคลังสื่อ','url'),
            'url'=>smartField('ปลายทางเมื่อคลิก','url')]],
        'sidebar_search'=>['ช่องค้นหาเว็บไซต์',[]],
    ];
    $registry = [];
    foreach ($widgets as $type => [$label,$fields]) {
        $registry[$type] = ['group'=>'วิดเจ็ตแถบข้าง','label'=>$label,'renderer'=>'sidebar-widget','children'=>[],
            'fields'=>['title'=>smartField('หัวข้อ','text',$label)]+$fields];
    }
    return $registry;
}

function smartSidebarNewsRows(PDO $db,string $type,int $category,int $limit): array {
    if ($type === 'sidebar_latest' || ($type === 'sidebar_announcements' && $category > 0)) {
        return getPublishedNewsItems($db,$limit,0,$category);
    }
    $where = 'n.is_active=1';
    $args = [];
    if ($category > 0) {
        $where .= ' AND n.category_id=?';
        $args[] = $category;
    } elseif ($type === 'sidebar_announcements') {
        $where .= " AND (c.name LIKE '%ประกาศ%' OR c.name LIKE '%ประชาสัมพันธ์%')";
    }
    $order = $type === 'sidebar_popular' ? 'n.views DESC,n.created_at DESC' : 'n.created_at DESC';
    $query = $db->prepare("SELECT n.id,n.title,n.image,UNIX_TIMESTAMP(n.created_at) AS published_at
        FROM news n LEFT JOIN categories c ON c.id=n.category_id WHERE $where ORDER BY $order,n.id DESC LIMIT $limit");
    $query->execute($args);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function smartSidebarMetrics(array $metrics): string {
    $rows = '';
    foreach ($metrics as [$label,$value]) {
        $rows .= '<div><dt>'.e($label).'</dt><dd>'.e(number_format((float)$value)).'</dd></div>';
    }
    return '<dl class="sena-sidebar-metrics">'.$rows.'</dl>';
}

function smartSidebarCalendar(PDO $db,string $configuredUrl): string {
    require_once __DIR__ . '/agency_calendar.php';
    $month = new DateTimeImmutable('first day of this month',new DateTimeZone('Asia/Bangkok'));
    $ym = $month->format('Y-m');
    $calEvents = agencyCalendarGetEvents($db, $ym, '', true);
    $dated = [];
    $daysInMonth = (int)$month->format('t');
    $monthStart = $ym . '-01';
    $monthEnd = sprintf('%s-%02d', $ym, $daysInMonth);
    foreach ($calEvents as $ev) {
        $s = max($ev['start_date'], $monthStart);
        $e = min($ev['end_date'] ?: $ev['start_date'], $monthEnd);
        $sDay = (int)substr($s, 8, 2);
        $eDay = (int)substr($e, 8, 2);
        for ($d = $sDay; $d <= $eDay; $d++) {
            $dated[$d][] = $ev;
        }
    }
    $days = str_repeat('<span aria-hidden="true"></span>',(int)$month->format('w'));
    $today = (int)(new DateTimeImmutable('today',$month->getTimezone()))->format('j');
    for ($day=1;$day<=$daysInMonth;$day++) {
        $date = $month->setDate((int)$month->format('Y'),(int)$month->format('n'),$day);
        $days .= '<time datetime="'.$date->format('Y-m-d').'"'.($today === $day ? ' aria-current="date"' : '')
            .(!empty($dated[$day]) ? ' class="has-activity" title="'.count($dated[$day]).' กิจกรรม"' : '').'>'.$day.'</time>';
    }
    $monthLabel = preg_replace('/^\d+\s+/u','',thaiDate($month->format('Y-m-d')));
    $html = '<p class="sena-sidebar-calendar-month">'.e($monthLabel).'</p><div class="sena-sidebar-calendar">'
        .'<b>อา</b><b>จ</b><b>อ</b><b>พ</b><b>พฤ</b><b>ศ</b><b>ส</b>'.$days.'</div>';
    if ($calEvents) {
        $html .= '<details open><summary>กิจกรรมเดือนนี้ ('.count($calEvents).')</summary><ul class="sena-sidebar-data-list">';
        foreach (array_slice($calEvents, 0, 5) as $ev) {
            $html .= '<li data-sidebar-event><a href="'.e(buildAppUrl('calendar.php?month='.$ym)).'">'
                .'<time datetime="'.e($ev['start_date']).'">'.e(thaiDateShort($ev['start_date'])).'</time>'
                .' · '.e($ev['title']).'</a></li>';
        }
        $html .= '</ul></details>';
    }
    $html .= '<p style="margin:8px 0 0;font-size:.8rem;"><a href="'.e(buildAppUrl('calendar.php')).'" style="color:#4f46e5;font-weight:600;text-decoration:none;">เปิดปฏิทินงานทั้งหมด (4 หมวดหมู่) →</a></p>';
    return $html;
}

function smartSidebarSubdistricts(int $limit = 17): string {
    require_once __DIR__ . '/sena_subdistricts_data.php';
    $all = getSenaSubdistrictsDirectory();
    $items = array_slice($all, 0, max(1, min(30, $limit)));
    if (empty($items)) {
        return '<p class="sena-sidebar-empty">ยังไม่มีข้อมูล ศกร.ระดับตำบล</p>';
    }

    $html = '<div class="sena-sd-widget" data-sd-widget>';
    $html .= '<div class="sena-sd-search">'
        . '<i data-lucide="search" aria-hidden="true"></i>'
        . '<input type="search" data-sd-widget-search placeholder="ค้นหาตำบล หรือชื่อครู..." aria-label="ค้นหา ศกร.ระดับตำบล หรือชื่อครู">'
        . '</div>';
    $html .= '<ul class="sena-sd-list" aria-label="รายชื่อ ศกร.ระดับตำบล อำเภอเสนา">';

    foreach ($items as $idx => $sd) {
        $name = trim((string)($sd['name'] ?? ''));
        $teacher = trim((string)($sd['teacher'] ?? ''));
        $phoneRaw = (string)($sd['phone'] ?? '');
        $phoneFmt = senaFormatPhone($phoneRaw);
        $phoneTel = preg_replace('/\D+/', '', $phoneRaw);
        $mapUrl = senaGoogleMapUrl($sd['lat'] ?? '', $sd['lng'] ?? '', 'ศกร.ตำบล' . $name . ' อำเภอเสนา จังหวัดพระนครศรีอยุธยา');
        $fbUrl = trim((string)($sd['facebook'] ?? ''));
        $haystack = implode(' ', array_filter(['ตำบล' . $name, $name, $teacher, $phoneRaw, $phoneFmt]));

        $html .= '<li class="sena-sd-item" data-sd-haystack="' . e($haystack) . '">';
        $html .= '<div class="sena-sd-top">'
            . '<strong class="sena-sd-name">ศกร.ตำบล' . e($name) . '</strong>'
            . '<span class="sena-sd-num">' . ($idx + 1) . '</span>'
            . '</div>';
        $html .= '<div class="sena-sd-teacher">'
            . '<i data-lucide="user-round" aria-hidden="true"></i>'
            . '<span>' . e($teacher !== '' ? $teacher : ('ประสานงาน ศกร.ตำบล' . $name)) . '</span>'
            . '</div>';
        $html .= '<div class="sena-sd-actions">';
        if ($phoneTel !== '') {
            $html .= '<a href="tel:' . e($phoneTel) . '" class="sena-sd-btn is-phone" title="โทรติดต่อ ศกร.ตำบล' . e($name) . '">'
                . '<i data-lucide="phone" aria-hidden="true"></i>'
                . '<span>' . e($phoneFmt) . '</span>'
                . '</a>';
        }
        $html .= '<a href="' . e($mapUrl) . '" target="_blank" rel="noopener noreferrer" class="sena-sd-btn is-map" title="เปิดแผนที่ GPS ศกร.ตำบล' . e($name) . '">'
            . '<i data-lucide="map-pin" aria-hidden="true"></i>'
            . '<span>แผนที่</span>'
            . '</a>';
        if ($fbUrl !== '') {
            $html .= '<a href="' . e($fbUrl) . '" target="_blank" rel="noopener noreferrer" class="sena-sd-btn is-fb" aria-label="เพจ Facebook ศกร.ตำบล' . e($name) . '" title="เพจ Facebook">'
                . '<i data-lucide="facebook" aria-hidden="true"></i>'
                . '</a>';
        }
        $html .= '</div></li>';
    }

    $html .= '</ul>';
    $html .= '<p class="sena-sd-empty" data-sd-widget-empty hidden>ไม่พบตำบลหรือชื่อครูที่ค้นหา</p>';
    $html .= '<a href="' . e(buildAppUrl('subdistricts.php')) . '" class="sena-sd-all-link">'
        . '<span>ดูทำเนียบ ศกร. 17 ตำบลทั้งหมด</span>'
        . '<i data-lucide="arrow-right" aria-hidden="true"></i>'
        . '</a>';
    $html .= '</div>';

    return $html;
}

function smartRenderSidebarWidget(PDO $db,string $type,array $p,string $attributes,bool $editing): string {
    $title = trim((string)($p['title'] ?? ''));
    if ($title === '' && $type === 'sidebar_subdistricts') {
        $title = 'ศกร.ระดับตำบล (17 ตำบล)';
    }
    $edit = $editing ? ' data-smart-edit="title"' : '';
    $limit = max(1,min(12,(int)($p['limit'] ?? 4)));
    $content = '';
    $details = '';
    switch ($type) {
        case 'sidebar_latest':
        case 'sidebar_popular':
        case 'sidebar_announcements':
            $items = smartSidebarNewsRows($db,$type,max(0,(int)$p['category']),$limit);
            if ($items) $content = '<ol class="sena-sidebar-data-list">';
            foreach ($items as $item) {
                $timestamp = (int)($item['published_at'] ?? 0);
                $date = $timestamp > 0 ? (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone('Asia/Bangkok')) : null;
                $image = publishedNewsImageUrl($item);
                $content .= '<li data-sidebar-news-item><a '.publishedNewsLinkAttributes($item).'>'
                    .($image !== '' ? '<img src="'.e($image).'" alt="" loading="lazy" decoding="async"' . (publishedNewsUsesFacebookImage($item) ? ' referrerpolicy="no-referrer"' : '').'>' : '')
                    .'<span>'.($date ? '<time datetime="'.$date->format('Y-m-d').'">'.e(thaiDateShort($date->format('Y-m-d'))).'</time>' : '')
                    .'<strong>'.e($item['title']).'</strong></span></a></li>';
            }
            if ($items) $content .= '</ol>';
            break;
        case 'sidebar_calendar':
            $content = smartSidebarCalendar($db,$p['url']);
            break;
        case 'sidebar_visits':
            $today = new DateTimeImmutable('today',new DateTimeZone('Asia/Bangkok'));
            $query = $db->prepare("SELECT COALESCE(SUM(visit_count),0) AS total,
                COALESCE(SUM(CASE WHEN visit_date >= ? THEN visit_count END),0) AS month,
                COALESCE(SUM(CASE WHEN visit_date = ? THEN visit_count END),0) AS today FROM visitor_stats");
            $query->execute([$today->modify('first day of this month')->format('Y-m-d'),$today->format('Y-m-d')]);
            $visits = $query->fetch(PDO::FETCH_ASSOC);
            $content = smartSidebarMetrics([['วันนี้',$visits['today']],['เดือนนี้',$visits['month']],['ทั้งหมด',$visits['total']]]);
            $pastWeek = [];
            for ($offset=6;$offset>=0;$offset--) $pastWeek[$today->modify('-'.$offset.' days')->format('Y-m-d')] = 0;
            $series = $db->prepare('SELECT visit_date,visit_count FROM visitor_stats WHERE visit_date BETWEEN ? AND ?');
            $series->execute([array_key_first($pastWeek),array_key_last($pastWeek)]);
            foreach ($series as $row) $pastWeek[$row['visit_date']] = (int)$row['visit_count'];
            $details = ' data-sidebar-series="'.e(cmsJsonEncode(array_values($pastWeek))).'"';
            break;
        case 'sidebar_learners':
            $year = $p['year'];
            if ($year === '') {
                $latest = $db->prepare("SELECT fiscal_year FROM smart_content_entries WHERE type_slug=? AND is_published=1
                    ORDER BY fiscal_year DESC LIMIT 1");
                $latest->execute([$p['type']]);
                $year = $latest->fetchColumn();
            }
            if ($year !== false) {
                $query = $db->prepare("SELECT title,fields FROM smart_content_entries WHERE type_slug=? AND fiscal_year=? AND is_published=1 ORDER BY id LIMIT 12");
                $query->execute([$p['type'],$year]);
                $metrics = [];
                foreach ($query as $row) {
                    $number = cmsJsonDecode($row['fields'])['value'] ?? null;
                    if (is_numeric($number) && is_finite((float)$number) && (float)$number >= 0) {
                        $metrics[] = [$row['title'],$number];
                    }
                }
                if ($metrics) $content = smartSidebarMetrics($metrics);
            }
            if ($content === '') $content = '<p class="sena-sidebar-empty">ยังไม่มีสถิติผู้เรียนที่เผยแพร่</p>';
            $stats = $db->query('SELECT COUNT(*) AS activities FROM operation_reports WHERE is_active=1 AND is_activity_report=1')->fetch(PDO::FETCH_ASSOC);
            if ((int)$stats['activities'] > 0) $content .= smartSidebarMetrics([['กิจกรรมที่เผยแพร่',$stats['activities']]]);
            break;
        case 'sidebar_carousel':
            foreach (array_slice(getActiveBanners(),0,$limit) as $banner) {
                $image = normalizeRichContentUrl((string)($banner['image'] ?? ''));
                if ($image === '') continue;
                $caption = (string)($banner['title'] ?? '');
                $url = smartSidebarHref((string)($banner['link'] ?? ''));
                $card = '<img src="'.e($image).'" alt="'.e($caption).'" loading="lazy" decoding="async">';
                if ($caption !== '') $card .= '<span>'.e($caption).'</span>';
                $content .= '<li>'.($url !== '' ? '<a href="'.e($url).'">'.$card.'</a>' : $card).'</li>';
            }
            if ($content !== '') $content = '<ul class="sena-sidebar-slides" data-sidebar-carousel aria-label="'.e($title).'">'.$content.'</ul>';
            break;
        case 'sidebar_subdistricts':
            $rawSdLimit = (int)($p['limit'] ?? 0);
            $sdLimit = $rawSdLimit > 0 ? min(30, $rawSdLimit) : 17;
            $content = smartSidebarSubdistricts($sdLimit);
            break;
        case 'sidebar_contact':
            $settings = getSettings(['phone','email','facebook','youtube','line']);
            $phone = preg_replace('/[^0-9+]/','',(string)($settings['phone'] ?? ''));
            $email = filter_var($settings['email'] ?? '',FILTER_VALIDATE_EMAIL);
            $links = [
                [buildAppUrl('contact.php'),'ติดต่อหน่วยงาน'],
                [$phone !== '' ? 'tel:'.$phone : '',(string)($settings['phone'] ?? '')],
                [$email ? 'mailto:'.$email : '',$email ?: ''],
                [smartSidebarHref((string)($settings['facebook'] ?? '')),'Facebook'],
                [smartSidebarHref((string)($settings['youtube'] ?? '')),'YouTube'],
                [smartSidebarHref((string)($settings['line'] ?? '')),'LINE'],
            ];
            $content = '<ul class="sena-sidebar-data-list">';
            foreach ($links as [$url,$label]) {
                if ($url !== '') $content .= '<li><a href="'.e($url).'">'.e($label).'</a></li>';
            }
            $content .= '</ul>';
            break;
        case 'sidebar_qr':
            $image = smartUrl($p['image']);
            $url = smartUrl($p['url']);
            if ($image !== '') {
                $content = '<img class="sena-sidebar-qr" src="'.e($image).'" alt="'.e($title).'"'
                    .($editing ? ' data-smart-field="image"' : '').' loading="lazy">';
                if ($url !== '') $content = '<a href="'.e($url).'">'.$content.'</a>';
            }
            break;
        case 'sidebar_search':
            $content = '<form class="sena-sidebar-search" method="get" action="'.e(buildAppUrl('search.php')).'">'
                .'<input type="search" name="q" aria-label="ค้นหาในเว็บไซต์" placeholder="ค้นหาในเว็บไซต์" required maxlength="100">'
                .'<button type="submit">ค้นหา</button></form>';
            break;
    }
    if ($content === '') $content = '<p class="sena-sidebar-empty">ยังไม่มีข้อมูลที่เผยแพร่สำหรับวิดเจ็ตนี้</p>';
    $headIcon = $type === 'sidebar_subdistricts' ? '<i data-lucide="map-pinned" style="width:16px;height:16px" aria-hidden="true"></i>' : '';
    return '<section'.$attributes.$details.'><h2 class="sidebar-card-header"'.$edit.'>'.$headIcon.e($title).'</h2>'
        .'<div class="sena-sidebar-widget-content">'.$content.'</div></section>';
}
