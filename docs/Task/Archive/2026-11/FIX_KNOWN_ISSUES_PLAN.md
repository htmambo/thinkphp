# 已知问题集中修复计划

**Status**: ✅ Completed (completion time: 2026-11-27)
**Creator**: Kimi Code

## 任务目标与背景

修复本轮项目审查中已经确认的代码缺陷，保留 ThinkPHP 3.2 存量应用的调用方式和主请求流程，并通过回归测试防止问题复发。PHP 最低版本已约定为 8.4，相关既有修改保留。

本任务只修改项目仓库。本机 Homebrew、PHP 扩展及 intl 配置不属于项目代码，不在本任务中修改。

## 问题分析与当前状态

- Provider 自动加载条件会跳过管理器，ValidationServiceProvider 使用不存在的 singleton 方法，失败日志检测方式无效。
- Container 构造异常后 buildStack 残留，联合类型反射调用会触发 Error。
- Validator 对未知规则和 confirmed 采用 fail-open，ValidateException 不能正确处理嵌套错误数组。
- Form、CsrfProtection、CsrfMiddleware 使用不同 Session Token 存储，CSRF 助手默认状态与中间件不一致。
- ResponseMiddleware 注册过晚且依赖已有输出缓冲区，无法覆盖典型 AJAX 输出。
- RateLimit 默认 memory 驱动不能跨 PHP-FPM 请求计数，代理头默认可伪造，Redis 计数不是原子操作。
- Log 的完整级别名称与配置缩写不匹配。
- IDE Helper 包含不存在的类映射，Console 输出存在 PHP 8.4 弃用语法。
- 当前测试只有 Container 和 Str 两组，不能覆盖上述问题。

## 任务拆分与变更内容

### 1. Provider、Container 与 Validator ✅

- 允许 ServiceProviderManager 正常自动加载，修复失败日志调用。
- 为 Container 增加与现有共享实例语义一致的 singleton 注册方法。
- 使用 try/finally 清理构造堆栈；对联合/交集类型提供受控解析或明确异常，不再触发反射方法 Error。
- Validator 对未知规则判定失败，confirmed 使用完整输入比较确认字段。
- ValidateException 展平错误消息并调用父类构造器。

### 2. CSRF、中间件、限流与日志 ✅

- Form 和 CsrfProtection 统一委托 CsrfTokenManager，保留原有公开 API。
- CSRF 助手与中间件统一默认关闭语义。
- ResponseMiddleware 在 app_begin 注册并主动管理输出缓冲区，处理 JSON 标量和禁用包装时的返回类型。
- 默认限流改为带 flock 的文件固定窗口计数；Redis 使用原子 Lua 计数；仅在 REMOTE_ADDR 属于配置白名单时信任代理头。
- Redis 不可用时降级到持久文件驱动，而不是请求级内存。
- Log 统一规范化和匹配级别缩写及 Monolog 完整名称。

### 3. IDE Helper 与兼容性清理 ✅

- 移除不存在的默认类映射，使用项目实际存在的 Request、Response、View、Db、Cache 等类。
- 将 `${var}` 字符串插值改为 `{$var}`。

### 4. 测试与验收 ✅

- 为上述缺陷增加独立单元测试和关键交互测试。
- 安装 Composer 开发依赖，运行完整 PHPUnit。
- 对 src 与 tests 全部 PHP 文件执行语法检查。
- 执行 composer validate 和 git diff --check。
- 验证典型 JSON 输出经过 ResponseMiddleware 包装、Form Token 能被 CsrfTokenManager 验证、文件限流可跨实例累计。

## 预期效果与验收标准

- 所有已复现缺陷均有对应测试，修复后测试通过。
- 完整 PHPUnit、语法检查、Composer 校验均通过，无新增警告或弃用输出。
- 旧 Controller、CSRF API 和 Hook 调用方式保持兼容。
- 不修改项目外系统配置，不执行 Git commit。

## 风险与缓解

- 响应输出缓冲会影响已有输出层级：仅在该功能显式开启时启用，并覆盖提前 exit 对应的 shutdown 路径测试。
- CSRF 默认统一可能改变未配置应用的隐藏字段输出：与中间件默认关闭保持一致，并保留显式开启后的完整行为。
- 文件限流依赖本地写入：使用独占锁、失败受控返回，并提供 Redis 原子驱动。
- 联合/交集依赖可能存在歧义：支持明确的已传对象，无法唯一推断时抛出项目异常而不是继续构造错误对象。

## 外部审查记录

- 需求审查调用 External Review MCP 时返回 HTTP 429（月度配额耗尽），未获得审查意见。
- 完整协议文件在本机两个约定路径均不存在；后续以本地测试、语法检查和差异审查交叉验证。
- 计划与代码审查再次返回 HTTP 429，未获得外部审查结论。

## 验收结果

- PHPUnit：43 个测试、121 个断言，全部通过。
- 语法检查：src 与 tests 共 341 个 PHP 文件，0 个失败。
- composer validate 与 git diff --check 通过。
- 已验证 Provider 真实启动、容器失败重试、联合类型对象注入、Validator confirmed/未知规则、CSRF 旧 API 与 Form/Manager 互通、响应输出包装、文件限流跨实例计数、Redis 原子调用、受信任代理、日志别名和 IDE 类映射。
- 额外修复了新组件误用 C() 第二参数导致配置被覆盖的问题、PermissionMiddleware 查询值直接拼接 SQL 的问题，并补齐 PSR-11 接口。
- 本机 PHP 已升级为 8.4.28；intl 重复加载属于项目外系统配置，仍未修改。
- 未执行 Git commit。
