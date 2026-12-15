<?php

/** Inspector and renderer use the same allowlist. CSS values are emitted only after validation. */
function smartVisualFields(): array {
    return [
        'width'=>['layout','ความกว้าง','width','size'],
        'minWidth'=>['layout','กว้างขั้นต่ำ','min-width','size'],
        'maxWidth'=>['layout','กว้างสูงสุด','max-width','size'],
        'height'=>['layout','ความสูง','height','size'],
        'margin'=>['layout','ขอบนอก','margin','space'],
        'padding'=>['layout','ขอบใน','padding','space'],
        'gap'=>['layout','ช่องว่าง','gap','size'],
        'offsetX'=>['layout','เลื่อนแนวนอน (px)','translate','offset'],
        'offsetY'=>['layout','เลื่อนแนวตั้ง (px)','translate','offset'],
        'display'=>['layout','รูปแบบจัดวาง','display',['block','flex','grid']],
        'direction'=>['layout','ทิศทาง Flex','flex-direction',['row','column','row-reverse','column-reverse']],
        'wrap'=>['layout','ตัดบรรทัด Flex','flex-wrap',['wrap','nowrap']],
        'align'=>['layout','จัดแนวลูก','align-items',['start','center','end','stretch','baseline']],
        'justify'=>['layout','กระจายลูก','justify-content',['start','center','end','space-between','space-around','space-evenly']],
        'self'=>['layout','จัดแนวตัวเอง','align-self',['auto','start','center','end','stretch']],
        'fontSize'=>['style','ขนาดตัวอักษร','font-size','size'],
        'fontWeight'=>['style','น้ำหนักตัวอักษร','font-weight',['300','400','500','600','700','800']],
        'lineHeight'=>['style','ความสูงบรรทัด','line-height',['1','1.2','1.4','1.5','1.6','1.8','2']],
        'textAlign'=>['style','จัดแนวข้อความ','text-align',['start','center','end','justify']],
        'textColor'=>['style','สีข้อความ','color','color'],
        'background'=>['style','สีพื้นหลัง','background-color','color'],
        'border'=>['style','ความหนาเส้นขอบ','border-width','size'],
        'borderColor'=>['style','สีเส้นขอบ','border-color','color'],
        'borderStyle'=>['style','รูปแบบเส้นขอบ','border-style',['none','solid','dashed','dotted']],
        'radius'=>['style','รัศมีมุม','border-radius','size'],
        'shadow'=>['style','เงา','box-shadow',['none','0 2px 8px #14274422','0 6px 24px #14274433']],
        'ratio'=>['style','อัตราส่วนภาพ','aspect-ratio','ratio'],
        'fit'=>['style','การครอบรูป','object-fit',['cover','contain','fill','scale-down']],
    ];
}

function smartVisualStyles(mixed $input): array {
    if (!is_array($input)) return [];
    $clean = [];
    foreach (smartVisualFields() as $key=>[,,$property,$rule]) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || strlen($value) > 64) continue;
        $dimension = '(?:0|(?:[0-9]{1,4}(?:\.[0-9]{1,2})?)(?:px|%|rem|em|vw|vh|dvh))';
        $ok = match ($rule) {
            'size' => preg_match('~^(?:'.$dimension.(in_array($key,['width','height','minWidth','maxWidth'],true) ? '|auto|none|fit-content' : '').')$~D',$value),
            'space' => preg_match('~^(?:'.($key === 'margin' ? '-?'.$dimension.'|auto' : $dimension).')(?: (?:'.($key === 'margin' ? '-?'.$dimension.'|auto' : $dimension).')){0,3}$~D',$value),
            'offset' => preg_match('/^-?[0-9]{1,4}px$/D',$value) && abs((int)$value) <= 2400,
            'color' => preg_match('/^#[0-9a-f]{6}$/iD',$value),
            'ratio' => preg_match('~^[1-9][0-9]{0,2} / [1-9][0-9]{0,2}$~D',$value),
            default => in_array($value,$rule,true),
        };
        if ($ok) $clean[$key] = $value;
    }
    return $clean;
}

function smartVisualReady(PDO $db): bool {
    return smartAvailable($db) && cmsTableExists($db,'smart_builder_audit')
        && cmsTableExists($db,'smart_release_sections') && cmsTableExists($db,'smart_component_library');
}

function smartLibraryItem(PDO $db, int $id): ?array {
    static $items = [];
    if (!cmsTableExists($db,'smart_component_library')) return null;
    if (!array_key_exists($id,$items)) {
        $stmt = $db->prepare('SELECT document FROM smart_component_library WHERE id=?');
        $stmt->execute([$id]);
        $document = $stmt->fetchColumn();
        $items[$id] = $document ? cmsJsonDecode($document) : null;
    }
    return $items[$id];
}
