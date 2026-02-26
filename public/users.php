<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$members = [
    ['name' => '陈晓', 'role' => '管理员', 'email' => 'chen.xiao@example.com', 'status' => 'active', 'lastActive' => '今天 09:12'],
    ['name' => '王磊', 'role' => '运营经理', 'email' => 'wang.lei@example.com', 'status' => 'active', 'lastActive' => '今天 08:47'],
    ['name' => '赵敏', 'role' => '数据分析', 'email' => 'zhao.min@example.com', 'status' => 'pending', 'lastActive' => '昨天 19:32'],
    ['name' => '刘涛', 'role' => '客服主管', 'email' => 'liu.tao@example.com', 'status' => 'active', 'lastActive' => '今天 10:01'],
    ['name' => '孙悦', 'role' => '市场运营', 'email' => 'sun.yue@example.com', 'status' => 'pending', 'lastActive' => '3 天前'],
];

render_page([
    'title' => '用户管理',
    'breadcrumbs' => [
        ['label' => '组织与权限', 'href' => '/users.php'],
        ['label' => '成员列表'],
    ],
    'activeNav' => 'users',
    'view' => 'users.php',
    'data' => compact('members'),
]);
