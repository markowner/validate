<?php

namespace Vat\Tests;

use PHPUnit\Framework\TestCase;
use Vat\Validate;
use Vat\Util;

class ValidateTest extends TestCase
{
    public function testCheckRequired()
    {
        $this->assertTrue(Validate::checkRequired('test'));
        $this->assertTrue(Validate::checkRequired(123));
        $this->assertFalse(Validate::checkRequired(''));
        $this->assertFalse(Validate::checkRequired(null));
    }

    public function testCheckNumber()
    {
        $this->assertTrue(Validate::checkNumber(123));
        $this->assertTrue(Validate::checkNumber('123'));
        $this->assertTrue(Validate::checkNumber(12.5));
        $this->assertFalse(Validate::checkNumber('abc'));
    }

    public function testCheckEmail()
    {
        $this->assertTrue(Validate::checkEmail('test@example.com'));
        $this->assertTrue(Validate::checkEmail('user.name+tag+sorting@example.com'));
        $this->assertFalse(Validate::checkEmail('invalid-email'));
        $this->assertFalse(Validate::checkEmail('test@'));
    }

    public function testCheckUrl()
    {
        $this->assertTrue(Validate::checkUrl('https://example.com'));
        $this->assertTrue(Validate::checkUrl('http://example.com'));
        $this->assertFalse(Validate::checkUrl('not-a-url'));
    }

    public function testCheckRange()
    {
        $rule = ['min' => 2, 'max' => 5];
        $this->assertTrue(Validate::checkRange('abc', $rule));
        $this->assertTrue(Validate::checkRange('ab', $rule));
        $this->assertTrue(Validate::checkRange('abcde', $rule));
        $this->assertFalse(Validate::checkRange('a', $rule));
        $this->assertFalse(Validate::checkRange('abcdef', $rule));
    }

    public function testCheckDate()
    {
        $this->assertTrue(Validate::checkDate('2024-01-01'));
        $this->assertTrue(Validate::checkDate('2024-12-31'));
        $this->assertFalse(Validate::checkDate('2024-13-01'));
        $this->assertFalse(Validate::checkDate('2024-01-32'));
    }

    public function testCheckMonth()
    {
        $this->assertTrue(Validate::checkMonth('2024-01'));
        $this->assertTrue(Validate::checkMonth('2024-12'));
        $this->assertFalse(Validate::checkMonth('2024-13'));
        $this->assertFalse(Validate::checkMonth('2024-00'));
    }

    public function testCheckDatetime()
    {
        $this->assertTrue(Validate::checkDatetime('2024-01-01 12:00:00'));
        $this->assertTrue(Validate::checkDatetime('2024-12-31 23:59:59'));
        $this->assertFalse(Validate::checkDatetime('2024-01-01'));
        $this->assertFalse(Validate::checkDatetime('2024-01-01 25:00:00'));
    }

    public function testCheckPassword()
    {
        $rule = ['min' => 6, 'max' => 20];
        $this->assertTrue(Validate::checkPassword('password', $rule));
        $this->assertFalse(Validate::checkPassword('12345', $rule));
    }

    public function testCheckSame()
    {
        $data = ['password' => 'secret', 'confirm' => 'secret'];
        $rule = ['field' => 'password'];
        $this->assertTrue(Validate::checkSame('secret', $rule, $data));
        
        $data = ['password' => 'secret', 'confirm' => 'different'];
        $this->assertFalse(Validate::checkSame('different', $rule, $data));
    }

    public function testCheckWithValidData()
    {
        $data = [
            'name' => '张三',
            'age' => 25,
            'email' => 'test@example.com'
        ];
        
        $rule = [
            'name',
            'age' => ['number' => ['message' => '年龄必须是数字']],
            'email' => '请输入正确的邮箱'
        ];
        
        $result = Validate::check($data, $rule);
        $this->assertEquals($data, $result);
    }

    public function testCheckWithInvalidData()
    {
        $data = [
            'name' => '',
            'age' => 25
        ];
        
        $rule = [
            'name' => '姓名不能为空'
        ];
        
        $this->expectException(\InvalidArgumentException::class);
        Validate::check($data, $rule);
    }

    public function testCheckWithCallback()
    {
        $data = ['name' => ''];
        $rule = ['name' => '姓名不能为空'];
        
        $result = Validate::check($data, $rule, function($message, $field) {
            return ['success' => false, 'message' => $message, 'field' => $field];
        });
        
        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertEquals('姓名不能为空', $result['message']);
    }

    public function testCheckWithFalse()
    {
        $data = ['name' => ''];
        $rule = ['name' => '姓名不能为空'];
        
        $result = Validate::check($data, $rule, false);
        
        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertEquals('姓名不能为空', $result['message']);
    }

    public function testSetErrorHandler()
    {
        Validate::setErrorHandler(function($message, $field) {
            return ['success' => false, 'global' => true];
        });
        
        $data = ['name' => ''];
        $rule = ['name' => '姓名不能为空'];
        
        $result = Validate::check($data, $rule);
        
        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertTrue($result['global']);
        
        Validate::setErrorHandler(null);
    }

    public function testUtilIsMobile()
    {
        $this->assertTrue(Util::isMobile('13800138000'));
        $this->assertTrue(Util::isMobile('15012345678'));
        $this->assertFalse(Util::isMobile('12345678901'));
        $this->assertFalse(Util::isMobile('1380013800'));
    }

    public function testUtilIsPhone()
    {
        $this->assertTrue(Util::isPhone('010-12345678'));
        $this->assertTrue(Util::isPhone('021-87654321'));
        $this->assertFalse(Util::isPhone('12345'));
    }

    public function testUtilValidateIDCard()
    {
        $this->assertTrue(Util::validateIDCard('11010519491231002X'));
        $this->assertFalse(Util::validateIDCard('123456789012345678'));
    }
}
