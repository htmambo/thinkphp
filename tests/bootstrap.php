<?php
/**
 * PHPUnit 引导文件：加载 Composer 自动加载器和全局助手函数，不启动框架应用。
 *
 * 注意：框架入口为 src/ThinkPHP.php（由应用入口脚本显式引入），
 * 单元测试只针对独立类，不应触发框架启动。
 */

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Helper/functions.php';

// 守卫：Composer 自动加载不应触发框架核心类加载。
// 若此守卫失败，说明有人把 src/ThinkPHP.php 重新加回了 composer.json 的 files 自动加载。
if (class_exists('Think\\Think', false)) {
    fwrite(STDERR, "FAIL: Think\\Think must not be loaded by composer autoload\n");
    exit(1);
}
