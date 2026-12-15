<?php

function smartRightSidebarTemplates(): array
{
    return [
        'r01' => [
            'label'=>'Classic Widget Stack', 'description'=>'การ์ดผู้บริหาร หมวดข่าว บริการและสถิติเรียงเต็มความกว้างทีละส่วน',
            'accent'=>'#3b188f', 'surface'=>'#ffffff', 'ink'=>'#18172d',
        ],
        'r02' => [
            'label'=>'Bento Grid', 'description'=>'ผู้บริหารและบริการเป็นการ์ดใหญ่ ปฏิทินและสถิติใช้ช่องย่อยที่ปรับตามพื้นที่',
            'accent'=>'#4b25c8', 'surface'=>'#fcfaff', 'ink'=>'#211542',
        ],
        'r03' => [
            'label'=>'Executive Showcase', 'description'=>'สไลด์ผู้บริหารพร้อมภาพบุคคลขนาดใหญ่ ปุ่มเลื่อน และสารจากผู้บริหาร',
            'accent'=>'#6229ae', 'surface'=>'#fffaff', 'ink'=>'#211344',
        ],
        'r04' => [
            'label'=>'Digital Service Center', 'description'=>'แอปบริการแบบไทล์ พร้อมค้นหา เลือกกลุ่มผู้ใช้ และปักหมุดบริการ',
            'accent'=>'#4721ac', 'surface'=>'#fdfcff', 'ink'=>'#1e143c',
        ],
        'r05' => [
            'label'=>'Tabbed Information Center', 'description'=>'แบ่งวิดเจ็ตเป็นแท็บผู้บริหาร ข่าว บริการ ปฏิทินและสถิติ',
            'accent'=>'#5126b9', 'surface'=>'#fcfaff', 'ink'=>'#211444',
        ],
        'r06' => [
            'label'=>'Activity Timeline', 'description'=>'ไทม์ไลน์ข่าวและกิจกรรมแยกเดือน พร้อมภาพประกอบและปฏิทิน',
            'accent'=>'#5319ce', 'surface'=>'#fcfaff', 'ink'=>'#191346',
        ],
        'r07' => [
            'label'=>'Analytics Dashboard', 'description'=>'การ์ดสถิติและแนวโน้มจากข้อมูลจริง เหมาะกับสรุปผู้เรียนและผู้เข้าเว็บไซต์',
            'accent'=>'#5627c4', 'surface'=>'#fbfaff', 'ink'=>'#201741',
        ],
        'r08' => [
            'label'=>'Editorial Magazine', 'description'=>'ข่าวเด่นใช้ภาพใหญ่ ตามด้วยข่าวสั้น หมวดแบบป้าย วิดีโอและผู้บริหารแบบย่อ',
            'accent'=>'#671853', 'surface'=>'#fffaf4', 'ink'=>'#301833',
        ],
        'r09' => [
            'label'=>'Thai Heritage Premium', 'description'=>'กรอบผู้บริหารและหัวข้อแบบไทยร่วมสมัย บริการทรงเฉพาะ และพื้นที่เนื้อหาท้องถิ่น',
            'accent'=>'#642154', 'surface'=>'#fff9ef', 'ink'=>'#361a3f',
        ],
        'r10' => [
            'label'=>'Collapsible Smart Widgets', 'description'=>'พับ ขยาย และปักหมุดวิดเจ็ต พร้อมโหมดกระชับและจัดลำดับส่วนตัว',
            'accent'=>'#4930cf', 'surface'=>'#f5f5ff', 'ink'=>'#1f1749',
        ],
    ];
}

/** Counts use the same active local articles and assigned Facebook posts as the public news archive. */
function smartRightSidebarNewsCount(?array $source): ?int
{
    $category = (int)($source['id'] ?? 0);
    if ($category <= 0) return null;
    static $counts = null;
    if ($counts === null) {
        $db = getDB();
        $counts = $db->query('SELECT category_id, COUNT(*) FROM news WHERE is_active = 1 AND category_id IS NOT NULL GROUP BY category_id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        $feed = getPublicFacebookNewsState($db);
        if (!empty($feed['enabled']) && !empty($feed['page_id'])) {
            $stmt = $db->prepare('SELECT o.category_id, COUNT(*) FROM facebook_news_overrides o
                JOIN facebook_news_posts p ON p.page_id = o.page_id AND p.post_id = o.post_id
                WHERE o.page_id = ? AND o.category_id IS NOT NULL GROUP BY o.category_id');
            $stmt->execute([$feed['page_id']]);
            foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $count) {
                $counts[$id] = ($counts[$id] ?? 0) + $count;
            }
        }
    }
    return (int)($counts[$category] ?? 0);
}
