<?php
/**
 * ตัวอย่างการตั้งค่าฐานข้อมูลของเว็บไซต์หลัก (sena_web) สำหรับโฮสติ้งจริง
 *
 * วิธีใช้บนโฮสติ้ง (เช่น krumost.com/sena_hub/):
 * 1. คัดลอกไฟล์นี้เป็น config/database.local.php (ไฟล์นี้ถูกซ่อนจาก Git และไม่ถูกทับเมื่อ git pull)
 * 2. กรอกชื่อฐานข้อมูล ผู้ใช้ และรหัสผ่านของฐานข้อมูล sena_web บนโฮสติ้ง
 *    (ต้องแยกคนละฐานข้อมูลกับ sena_digital_hub ของ /hub/ เพราะมีตาราง settings ซ้ำกัน)
 */
return [
    'host' => 'localhost',
    'port' => '3306',
    'dbname' => 'YOUR_HOSTING_SENA_WEB_DB',
    'username' => 'YOUR_HOSTING_DB_USER',
    'password' => 'YOUR_HOSTING_DB_PASSWORD',
    'charset' => 'utf8mb4',
];
