<?php
/*********************************************************************
 *  HANDLER – (Reservado)  Actualmente sin operaciones
 *  (Se mantiene para compatibilidad futura)
 *********************************************************************/
session_start();
header('Content-Type: application/json');

echo json_encode(['ok'=>false,'msg'=>'Sin operaciones disponibles en este momento']);
