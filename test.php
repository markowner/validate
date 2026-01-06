<?php

namespace Vat;

require_once __DIR__ . '/src/Validate.php';

echo "=== Validate 类测试（回调函数控制异常）===\n\n";

$data = [
    'name' => '张三',
    'age' => 25,
    'email' => 'test@example.com'
];

$rule = [
    'name',
    'age',
    'email' => '请输入正确的邮箱'
];

$invalidData = [
    'name' => '',
    'age' => 25
];
$invalidRule = [
    'name' => '姓名不能为空'
];

echo "1. 测试默认方式（抛出 InvalidArgumentException）：\n";
try {
    $result = Validate::check($data, $rule);
    echo "✓ 验证通过\n";
} catch (\InvalidArgumentException $e) {
    echo "✗ 验证失败：" . $e->getMessage() . "\n";
}
echo "\n";

echo "2. 测试回调函数返回自定义结果（不抛出异常）：\n";
$result = Validate::check($invalidData, $invalidRule, function($message, $field) {
    echo "  → 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false, 'custom' => true];
});
print_r($result);
echo "\n";

echo "3. 测试回调函数抛出异常：\n";
try {
    $result = Validate::check($invalidData, $invalidRule, function($message, $field) {
        echo "  → 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
        throw new \Exception("自定义异常：{$message}");
    });
    echo "✓ 验证通过\n";
} catch (\Exception $e) {
    echo "✓ 捕获异常：" . $e->getMessage() . "\n";
}
echo "\n";

echo "4. 测试回调函数返回 null（继续默认处理，抛出异常）：\n";
try {
    $result = Validate::check($invalidData, $invalidRule, function($message, $field) {
        echo "  → 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
        echo "  → 回调返回 null，继续默认处理\n";
        return null;
    });
    echo "✓ 验证通过\n";
} catch (\InvalidArgumentException $e) {
    echo "✓ 默认异常被抛出：" . $e->getMessage() . "\n";
}
echo "\n";

echo "5. 测试 false + 回调函数（回调优先）：\n";
$result = Validate::check($invalidData, $invalidRule, function($message, $field) {
    echo "  → 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false, 'callback_with_false' => true];
});
print_r($result);
echo "\n";

echo "6. 测试全局错误处理器：\n";
Validate::setErrorHandler(function($message, $field) {
    echo "  → 全局回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false, 'global_handler' => true];
});

$result = Validate::check($invalidData, $invalidRule);
print_r($result);
echo "\n";

echo "7. 测试 check() 回调优先级高于全局回调：\n";
Validate::setErrorHandler(function($message, $field) {
    echo "  → 全局回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false, 'global_handler' => true];
});

$result = Validate::check($invalidData, $invalidRule, function($message, $field) {
    echo "  → check() 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false, 'check_callback' => true];
});
print_r($result);
echo "\n";

echo "8. 测试验证通过时回调不被调用：\n";
$result = Validate::check($data, $rule, function($message, $field) {
    echo "  → 回调被调用：字段 [{$field}] 验证失败 - {$message}\n";
    return ['success' => false];
});

if (!isset($result['success'])) {
    echo "✓ 验证通过，回调未被触发\n";
    print_r($result);
} else {
    echo "✗ 验证失败\n";
}
echo "\n";

echo "9. 测试重置处理器：\n";
Validate::setErrorHandler(null);
try {
    $result = Validate::check($invalidData, $invalidRule);
    echo "✓ 验证通过\n";
} catch (\InvalidArgumentException $e) {
    echo "✓ 恢复默认异常：{$e->getMessage()}\n";
}
echo "\n";

echo "=== 测试完成 ===\n";
