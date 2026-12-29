<?php
/**
 * TRUCK_UPDATE_STRATEGY:
 * - always        = อัปเดต company_id ของรถทุกครั้งที่มีการส่งบริษัทใหม่
 * - only_if_null  = อัปเดตเมื่อเดิมเป็น NULL เท่านั้น
 * - never         = ไม่อัปเดตตาราง trucks อัตโนมัติ
 */
define('TRUCK_UPDATE_STRATEGY', 'always'); 
