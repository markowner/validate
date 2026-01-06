<?php

require_once __DIR__ . '/vendor/autoload.php';

use Vat\Validate;

echo "=== Vat/Validate 使用示例 ===\n\n";

// 示例数据
$data = [
    'name' => '张三',
    'age' => 25,
    'email' => 'test@example.com',
    'password' => 'password123',
    'password_confirm' => 'password123',
    'mobile' => '13800138000',
    'idcard' => '11010519491231002X'
];

// 验证规则
$rule = [
    'name' => '姓名不能为空',
    'age' => [
        'number' => ['message' => '年龄必须是数字'],
        'range' => ['min' => 18, 'max' => 60, 'message' => '年龄必须在18到60之间']
    ],
    'email' => '请输入正确的邮箱',
    'password' => [
        'password' => [
            'message' => '请输入正确的密码',
            'min' => 6,
            'max' => 20,
            'letter' => 3,
            'numeric' => true
        ]
    ],
    'password_confirm' => [
        'same' => [
            'message' => '两次密码不一致',
            'field' => 'password'
        ]
    ],
    'mobile' => '请输入正确的手机号',
    'idcard' => '请输入正确的身份证号'
];

// 方式1：默认方式（抛出异常）
echo "1. 默认方式（抛出异常）：\n";
try {
    $result = Validate::check($data, $rule);
    echo "✓ 验证通过！\n";
    print_r($result);
} catch (\InvalidArgumentException $e) {
    echo "✗ 验证失败：" . $e->getMessage() . "\n";
}
echo "\n";

// 方式2：不抛出异常
echo "2. 不抛出异常：\n";
$result = Validate::check($data, $rule, false);
if (isset($result['success']) && $result['success'] === false) {
    echo "✗ 验证失败：{$result['message']}\n";
} else {
    echo "✓ 验证通过！\n";
    print_r($result);
}
echo "\n";

// 方式3：使用回调函数
echo "3. 使用回调函数：\n";
$result = Validate::check($data, $rule, function($message, $field) {
    echo "  → 验证失败：字段 [{$field}] - {$message}\n";
    return ['success' => false, 'error' => $message];
});

if (!isset($result['success'])) {
    echo "✓ 验证通过！\n";
    print_r($result);
}
echo "\n";

// 方式4：使用全局错误处理器
echo "4. 使用全局错误处理器：\n";
Validate::setErrorHandler(function($message, $field) {
    echo "  → 全局处理器：字段 [{$field}] - {$message}\n";
    return ['success' => false, 'global' => true];
});

$result = Validate::check($data, $rule);
if (!isset($result['success'])) {
    echo "✓ 验证通过！\n";
    print_r($result);
}
echo "\n";

// 重置处理器
Validate::setErrorHandler(null);

// 测试验证失败的情况
echo "5. 测试验证失败：\n";
$invalidData = [
    'name' => '',
    'age' => 15,
    'email' => 'invalid-email'
];

$result = Validate::check($invalidData, $rule, function($message, $field) {
    echo "  → 验证失败：字段 [{$field}] - {$message}\n";
    return ['success' => false, 'field' => $field, 'message' => $message];
});

print_r($result);
echo "\n";

echo "=== 示例结束 ===\n";
