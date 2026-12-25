<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/draw_actions.php';

require_post();
$action = input('action');
$me = require_staff(in_array($action, ['auto', 'reset'], true));
draw_action($action, $me['name']);
