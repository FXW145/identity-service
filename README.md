# Identity Service

## 1. 服务概述
- **领域边界**：管理平台级用户身份生命周期，包含账户注册、认证、JWT 令牌管理、邮箱验证、密码重置、双因素认证、用户个人资料、用户关注关系、系统角色与权限（RBAC）。
- **核心职责**：
  - 用户注册与登录，JWT 令牌的签发、刷新与吊销（含全局登出）
  - 邮箱验证与密码重置流程
  - 双因素认证（TOTP + 恢复码）的全生命周期管理
  - 用户个人资料（头像、密码、邮箱、语言偏好等）的 CRUD
  - 用户间的全局关注/取关关系管理
  - 用户通知与聊天偏好设置
  - 系统级 RBAC：角色（Role）与权限（Permission）的 CRUD，用户-角色分配，权限中间件拦截
  - 令牌版本控制：通过 `jwt_version` 实现全局登出，中间件 `CheckJwtVersion` 检测版本不匹配

## 2. 领域模型

### 聚合根（AR）

| 实体 | 用途 | 关键字段 |
|------|------|----------|
| **User** | 平台核心用户实体，承载认证信息与个人资料 | `id`, `name`, `email`, `password`, `jwt_version`, `two_factor_secret`, `two_factor_confirmed_at`, `two_factor_recovery_codes`, `avatar_path`, `bio`, `location`, `website_url`, `social_links`(facebook/instagram/linkedin/twitter/youtube), `role`(super_admin/admin/user), `locale`, `notification_settings`, `chat_settings`, `last_active_at`, `last_login_at`, `points`, `level`, `is_suspended`, `is_banned`, `referral_code`, `referred_by_user_id` |

### 实体

| 实体 | 用途 | 关键字段 |
|------|------|----------|
| **Role** | 系统角色定义，关联一组权限 | `id`, `name`, `slug`, `description`, `is_system`（系统角色不可删除/修改） |
| **Permission** | 权限定义，关联模块和操作 | `id`, `module`, `key`, `name`, `description` |

### 值对象（VO）

| 值对象 | 用途 |
|--------|------|
| `notification_settings` (User) | JSON 数组，结构：`{new_follower, likes, ka_ching, affiliate_referral, weekly_digest, email_notifications, push_notifications}` |
| `chat_settings` (User) | JSON 数组，结构：`{desktop_notifications, email_notifications, message_permission, blocked_user_ids}` |

### 关系

- User `belongsToMany` Role (通过 `user_role` 中间表)
- Role `belongsToMany` Permission (通过 `role_permission` 中间表)
- User `belongsToMany` User (通过 `user_follows` 中间表，`follower_id` → `following_id`)

## 3. 服务契约（对外暴露的接口）

### 认证（Auth）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `register` | `(RegisterRequest): JsonResponse` | 命令 | 注册新用户，签发 JWT，发送验证邮件，处理推荐归因，分配免费订阅计划 |
| `login` | `(LoginRequest): JsonResponse` | 命令 | 邮箱+密码登录，限速 5 次/分钟/IP+邮箱，若启用 2FA 则返回 `requires_two_factor: true` |
| `me` | `(): JsonResponse` | 查询 | 获取当前认证用户信息 |
| `refresh` | `(): JsonResponse` | 命令 | 刷新 JWT 令牌 |
| `logout` | `(): JsonResponse` | 命令 | 登出当前令牌 |
| `logoutEverywhere` | `(): JsonResponse` | 命令 | 全局登出：递增 `jwt_version`，使所有现有令牌失效 |

### 邮箱验证（EmailVerification）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `verify` | `(Request{id, hash}): JsonResponse` | 命令 | 验证邮箱，校验 `sha1(email)` 与传入 hash 是否匹配 |
| `resend` | `(Request): JsonResponse` | 命令 | 重发验证邮件，限速 1 次/分钟/用户 |

### 密码重置（PasswordReset）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `forgot` | `(Request{email}): JsonResponse` | 命令 | 发送重置链接，限速 3 次/小时/邮箱，始终返回成功（防邮箱枚举） |
| `reset` | `(Request{token, email, password}): JsonResponse` | 命令 | 使用令牌重置密码 |

### 双因素认证（TwoFactor）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `setup` | `(Request): JsonResponse` | 命令 | 生成 TOTP 密钥和 QR 码 URL，暂存加密密钥到 `two_factor_secret` |
| `confirm` | `(Request{code}): JsonResponse` | 命令 | 验证 TOTP 码确认启用，生成 8 个恢复码 |
| `disable` | `(Request{password}): JsonResponse` | 命令 | 关闭 2FA，需当前密码确认 |
| `status` | `(Request): JsonResponse` | 查询 | 获取用户 2FA 启用状态 |
| `verify` | `(Request{email, code}): JsonResponse` | 命令 | 登录期间验证 TOTP 码或恢复码，成功后签发 JWT |

### 用户资料（UserProfile）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `show` | `(): JsonResponse` | 查询 | 获取当前用户完整资料（含徽章） |
| `update` | `(UpdateProfileRequest): JsonResponse` | 命令 | 更新个人资料（name, bio, social links 等） |
| `changePassword` | `(ChangePasswordRequest): JsonResponse` | 命令 | 修改密码：验证旧密码，更新后重新签发 JWT |
| `uploadAvatar` | `(Request{avatar}): JsonResponse` | 命令 | 上传头像（jpg/jpeg/png/webp, max 2MB） |
| `changeEmail` | `(Request{email, current_password}): JsonResponse` | 命令 | 修改邮箱：验证密码，设置 `email_verified_at=null`，发送验证邮件 |
| `updateLocale` | `(Request{locale}): JsonResponse` | 命令 | 更新语言偏好（en/zh-CN/zh_CN） |
| `destroy` | `(): JsonResponse` | 命令 | 删除账号（软删除） |
| `myPermissions` | `(): JsonResponse` | 查询 | 获取当前用户所有权限列表 |
| `publicProfile` | `(int $id): JsonResponse` | 查询 | 获取指定用户的公开资料（无需认证） |
| `userPosts` | `(int $id, Request): JsonResponse` | 查询 | 获取指定用户的帖子（无需认证） |
| `userCommunities` | `(int $id): JsonResponse` | 查询 | 获取指定用户加入的社区（无需认证） |

### 用户关注（Follow）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `follow` | `(int $id): JsonResponse` | 命令 | 关注用户，发送 `new_follower` 通知 |
| `unfollow` | `(int $id): JsonResponse` | 命令 | 取关用户 |
| `followers` | `(int $id): JsonResponse` | 查询 | 获取用户的粉丝列表 |
| `following` | `(int $id): JsonResponse` | 查询 | 获取用户正在关注的人 |
| `followStatus` | `(int $id): JsonResponse` | 查询 | 获取当前用户与目标用户的互关注状态 |

### 用户设置（UserSettings）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `show` | `(Request): JsonResponse` | 查询 | 获取通知设置与聊天设置 |
| `updateNotifications` | `(Request): JsonResponse` | 命令 | 更新通知偏好（new_follower, likes, email 等） |
| `updateChat` | `(Request): JsonResponse` | 命令 | 更新聊天偏好（桌面通知, 邮件通知, 消息权限） |
| `blockUser` | `(int $userId, Request): JsonResponse` | 命令 | 屏蔽用户消息 |
| `unblockUser` | `(int $userId, Request): JsonResponse` | 命令 | 取消屏蔽用户 |

### 角色与权限管理（Role）

| 方法 | 签名 | 类型 | 说明 |
|------|------|------|------|
| `index` | `(): JsonResponse` | 查询 | 列出所有角色（含权限数、用户数） |
| `show` | `(int $id): JsonResponse` | 查询 | 查看角色详情（含关联权限） |
| `store` | `(Request{name, slug, description, permission_ids?}): JsonResponse` | 命令 | 创建角色 |
| `update` | `(Request, int $id): JsonResponse` | 命令 | 更新角色（系统角色不可修改） |
| `destroy` | `(int $id): JsonResponse` | 命令 | 删除角色（系统角色不可删除） |
| `permissions` | `(): JsonResponse` | 查询 | 获取所有权限定义列表 |
| `userRoles` | `(int $userId): JsonResponse` | 查询 | 查看用户已分配的角色 |
| `assignRoles` | `(Request{role_ids}, int $userId): JsonResponse` | 命令 | 为用户分配角色 |
| `removeRole` | `(int $userId, int $roleId): JsonResponse` | 命令 | 移除用户的角色 |

### 内部服务

| 服务 | 方法 | 说明 |
|------|------|------|
| `PermissionService` | `hasPermission(User, string key): bool` | 检查用户是否拥有指定权限，`super_admin` 始终返回 `true` |
| `PermissionService` | `hasAnyPermission(User, array keys): bool` | 检查用户是否有任意一个权限 |
| `PermissionService` | `getUserPermissions(User): Collection` | 获取用户所有权限 |
| `PermissionService` | `assignRole(User, Role, ?User assignedBy): void` | 分配角色（记录分配者） |
| `PermissionService` | `revokeRole(User, Role): void` | 撤销角色 |
| `TotpService` | `generateSecret(): string` | 生成 Base32 TOTP 密钥 |
| `TotpService` | `getQrCodeUrl(string secret, string email): string` | 生成 QR 码 URL |
| `TotpService` | `verify(string secret, string code): bool` | 验证 TOTP 码（±1 时间窗口） |
| `TotpService` | `generateRecoveryCodes(): array` | 生成 8 个恢复码 |
| `TotpService` | `hashRecoveryCodes(array): array` | 哈希恢复码用于存储 |
| `TotpService` | `verifyRecoveryCode(string, array): ?array` | 验证恢复码，返回剩余码（已移除已用码）或 null |

### 中间件

| 中间件 | 说明 |
|--------|------|
| `CheckJwtVersion` | 解析 JWT payload，对比 `jwt_version` 与数据库值，不匹配时返回 401。独立于 auth guard 运行 |
| `CheckPermission` | 路由中间件别名 `permission`，接收权限 key 列表参数，`super_admin` 自动通过 |

## 4. 依赖关系

### 依赖的服务（本服务调用谁）

| 服务 | 用途 |
|------|------|
| **Core** | `ApiResponse` 统一响应格式，`BusinessCode` 业务状态码，`BusinessException` 业务异常 | 同模块内直接调用 |
| **Notification** | 关注时发送站内通知 | `ServiceCaller::call('notification', 'dispatch', ['userId' => ..., 'type' => 'new_follower', ...])` |
| **Payment** | 注册时查询免费订阅计划并自动分配 | `ServiceCaller::call('payment', 'getFreePlan', [...])`、`ServiceCaller::call('payment', 'assignFreeSubscription', ['userId' => ...])` |
| **Engagement** (Phase 2) | 每日登录积分奖励 | `ServiceCaller::call('engagement', 'awardDailyLoginPoints', ['userId' => ...])` |

**重要：Identity 不直接 import 或使用任何其他模块的 Model/Service 类。**
- 不直接引用 `App\Modules\Content\Services\PointsService`
- 不直接引用 `App\Modules\Content\Models\PricingPlan` 或 `Subscription`
- 所有跨模块操作必须通过 ServiceCaller 调用目标服务暴露的契约接口

### 被依赖的服务（谁调用本服务）

所有其他模块通过 ServiceCaller 依赖 Identity 进行认证和权限验证：
- **Community** — `ServiceCaller::call('identity', 'authenticate', [...])` + `ServiceCaller::call('identity', 'checkPermission', ['user' => ..., 'permission' => 'community.create'])`
- **Discussion** — `ServiceCaller::call('identity', 'authenticate', [...])`
- **Learning** — `ServiceCaller::call('identity', 'authenticate', [...])` + `ServiceCaller::call('identity', 'isAdmin', ['userId' => ...])`
- **Admin** — `ServiceCaller::call('identity', 'authenticate', [...])` + `ServiceCaller::call('identity', 'checkPermission', [...])`
- **Payment** — `ServiceCaller::call('identity', 'authenticate', [...])`
- **Messaging** — `ServiceCaller::call('identity', 'authenticate', [...])`

### 数据引用（本服务持有外部 ID）

- `User.referred_by_user_id` — 指向推荐人（自身 User）
- 中间表 `user_role.assigned_by` — 指向角色分配者（User）
- 中间表 `user_follows.follower_id` / `following_id` — 用户关注关系

## 5. 当前代码状态

### 当前分布

| 位置 | 内容 | 约行数 |
|------|------|--------|
| `app/Models/User.php` | 用户主模型（JWTSubject, MustVerifyEmail, 角色/权限/关注/社区关系） | 295 |
| `app/Modules/Auth/Controllers/` | AuthController, EmailVerificationController, PasswordResetController, TwoFactorController | 600 |
| `app/Modules/Auth/Middleware/` | CheckJwtVersion | 104 |
| `app/Modules/Auth/Requests/` | LoginRequest, RegisterRequest | 80 |
| `app/Modules/Auth/Notifications/` | VerifyEmail, ResetPassword | 68 |
| `app/Modules/Auth/Routes/api.php` | 认证路由 | 35 |
| `app/Modules/Auth/AuthServiceProvider.php` | 服务提供者 | 23 |
| `app/Modules/Auth/Database/Seeders/UserSeeder.php` | 测试用户种子 | 31 |
| `app/Modules/User/Controllers/` | UserProfileController, FollowController | 549 |
| `app/Modules/User/Requests/` | ChangePasswordRequest, UpdateProfileRequest | 60 |
| `app/Modules/User/Routes/api.php` | 用户路由 | 33 |
| `app/Modules/Permission/Controllers/RoleController.php` | 角色管理 CRUD | 144 |
| `app/Modules/Permission/Models/` | Role, Permission | 67 |
| `app/Modules/Permission/Services/PermissionService.php` | 权限验证服务 | 65 |
| `app/Modules/Permission/Middleware/CheckPermission.php` | 权限中间件 | 57 |
| `app/Modules/Permission/Routes/api.php` | 权限管理路由 | 20 |
| `app/Modules/Permission/PermissionServiceProvider.php` | 服务提供者（注册中间件别名） | 28 |
| `app/Modules/Permission/Database/Seeders/RolePermissionSeeder.php` | 角色与权限种子 | 120 |
| `app/Modules/Core/Controllers/UserSettingsController.php` | 用户通知/聊天设置 | 178 |
| `app/Services/TotpService.php` | TOTP 核心算法实现 | 191 |

**总计约 2800 行 PHP 代码**，分布在 Auth、User、Permission 三个现有模块 + Core 的 UserSettingsController + User 模型 + TotpService。

### 现有功能完整度评估

- **认证系统**：完整。注册、登录、令牌刷新、登出、全局登出一应俱全。限速保护到位。
- **邮箱验证**：完整。验证与重发均有 rate limiting。
- **密码重置**：完整。防邮箱枚举，令牌过期处理。
- **双因素认证**：完整。TOTP 设置/确认/禁用/挑战全流程，支持恢复码，支持登录时自动检测。
- **用户资料**：完整。头像上传、密码修改、邮箱修改、语言偏好、账号删除。
- **用户关注**：完整。关注/取关 + 通知，互关状态查询。
- **用户设置**：完整。通知偏好、聊天偏好、用户屏蔽。
- **RBAC 角色权限**：完整。角色 CRUD、权限列表、用户-角色分配/移除，系统角色保护，super_admin 全局豁免。

**状态：所有功能均已实现并可正常工作。迁移主要是代码重组而非功能新增。**

## 6. 迁移方案

### 目标结构

```
app/Modules/Identity/
├── README.md
├── module.json
├── IdentityServiceProvider.php
├── Controllers/
│   ├── AuthController.php              ← 从 Auth/Controllers/
│   ├── EmailVerificationController.php ← 从 Auth/Controllers/
│   ├── PasswordResetController.php     ← 从 Auth/Controllers/
│   ├── TwoFactorController.php         ← 从 Auth/Controllers/
│   ├── UserProfileController.php       ← 从 User/Controllers/
│   ├── FollowController.php            ← 从 User/Controllers/
│   ├── UserSettingsController.php      ← 从 Core/Controllers/
│   └── RoleController.php              ← 从 Permission/Controllers/
├── Middleware/
│   ├── CheckJwtVersion.php             ← 从 Auth/Middleware/
│   └── CheckPermission.php             ← 从 Permission/Middleware/
├── Models/
│   ├── User.php                        ← 从 app/Models/ (或保留原位置，通过 use 引用)
│   ├── Role.php                        ← 从 Permission/Models/
│   └── Permission.php                  ← 从 Permission/Models/
├── Services/
│   ├── AuthService.php                 ← 新建/提取
│   ├── PermissionService.php           ← 从 Permission/Services/
│   └── TotpService.php                 ← 从 app/Services/
├── Requests/                           ← 从 Auth/Requests/ + User/Requests/
├── Notifications/                      ← 从 Auth/Notifications/
├── Routes/
│   └── api.php                         ← 合并 Auth + User + Permission + UserSettings 路由
├── Database/
│   └── Seeders/                        ← 合并 UserSeeder + RolePermissionSeeder
└── Migrations/                         ← 如 user 表迁移需要管理
```

### 迁移步骤

1. **创建目录结构**：在 `app/Modules/Identity/` 下创建 `Controllers/`, `Middleware/`, `Models/`, `Services/`, `Requests/`, `Notifications/`, `Routes/`, `Database/Seeders/`, `Migrations/`
2. **移动控制器**：
   - `Auth/Controllers/*` → `Identity/Controllers/`
   - `User/Controllers/*` → `Identity/Controllers/`
   - `Core/Controllers/UserSettingsController.php` → `Identity/Controllers/`
   - `Permission/Controllers/RoleController.php` → `Identity/Controllers/`
3. **移动中间件**：
   - `Auth/Middleware/CheckJwtVersion.php` → `Identity/Middleware/`
   - `Permission/Middleware/CheckPermission.php` → `Identity/Middleware/`
4. **移动模型**：
   - `Permission/Models/Role.php` → `Identity/Models/`
   - `Permission/Models/Permission.php` → `Identity/Models/`
   - `app/Models/User.php` → `Identity/Models/` （或保留原位置，统一用 `use App\...` 引用）
5. **移动服务**：
   - `Permission/Services/PermissionService.php` → `Identity/Services/`
   - `app/Services/TotpService.php` → `Identity/Services/`
6. **合并路由**：合并 `Auth/Routes/api.php`, `User/Routes/api.php`, `Permission/Routes/api.php` 及 `Core/Routes/api.php` 中 UserSettings 相关路由到 `Identity/Routes/api.php`
7. **更新命名空间**：所有移动的文件从 `App\Modules\Auth`, `App\Modules\User`, `App\Modules\Permission` 改为 `App\Modules\Identity`
8. **更新 ServiceProvider**：创建 `IdentityServiceProvider`，合并原有 Auth/User/Permission 三个 Provider 的注册逻辑，注册 `CheckJwtVersion` 和 `CheckPermission` 中间件别名
9. **更新 module.json**：创建新的 module.json，合并原有配置
10. **更新引用**：全局搜索替换旧命名空间的 use 语句

### 迁移风险点

- **User 模型位置**：当前在 `app/Models/User.php`，被大量模块引用。迁移时需要决定是移入 Identity 还是保留在 `app/Models/`。建议**保留在 `app/Models/`** 以避免大量文件改动。
- **TotpService**：当前在 `app/Services/TotpService.php`，可能存在其他引用。
- **CheckJwtVersion 中间件**：当前通过 `bootstrap/app.php` 或 Kernel 注册，迁移后需更新注册路径。
- **CheckPermission 中间件别名**：当前在 `PermissionServiceProvider` 中注册为 `permission`，迁移后需在 `IdentityServiceProvider` 中保持。
- **ReferralService 依赖**：AuthController 构造函数直接注入 `ReferralService`，该服务不在 Identity 范围内，迁移后需保持依赖注入。
- **数据库迁移**：`user_role`、`role_permission`、`user_follows` 等中间表的迁移目前可能在各模块分散定义，需统一管理。

## 7. 数据库表

| 表名 | 所属实体 | 来源 |
|------|----------|------|
| `users` | User (AR) | 主迁移 |
| `roles` | Role | Permission 模块 |
| `permissions` | Permission | Permission 模块 |
| `user_role` | 中间表 (User ↔ Role) | Permission 模块 |
| `role_permission` | 中间表 (Role ↔ Permission) | Permission 模块 |
| `user_follows` | 中间表 (User ↔ User) | User 模块 |
| `password_reset_tokens` | Laravel 内置 | Auth 模块 |

## 8. Phase 1 范围

- **Phase 1（当前）**：完成文件迁移、命名空间更新、Provider 合并、路由合并、确保 CI 全绿
  - 核心认证（register, login, logout, refresh, me）
  - 邮箱验证与密码重置
  - 双因素认证
  - 用户资料 CRUD + 头像上传
  - 用户全局关注
  - 用户通知/聊天设置
  - RBAC 角色权限管理
  - CheckJwtVersion + CheckPermission 中间件

- **Phase 2（延迟）**：
  - 提取 `AuthService`：将 AuthController 中的业务逻辑（如 `awardDailyLoginPoints`, `tokenPayload`）抽取到独立 Service
  - OAuth 第三方登录（Google, GitHub 等）
  - 账号恢复流程（通过备用邮箱/手机号）
  - 登录设备管理与历史记录

## 9. 开放问题

1. **User 模型归属**：`app/Models/User.php` 是否移入 Identity 模块？保留在 `app/Models/` 可减少改动量，但不符合模块化原则。建议 Phase 2 再处理。
2. **ReferralService 归属**：推荐服务目前为独立 `app/Services/ReferralService.php`，是否应归入 Identity 或作为独立模块？推荐是 Growth/Referral 独立模块。
3. **与 Community 的边界**：社区级角色（owner/moderator/member）完全属于 Community 模块，与 Identity 的系统角色是两层独立体系。跨模块权限验证通过 `User.isAdmin()` 和 `PermissionService.hasPermission()` 契约完成，不应混淆。
4. **TotpService 与 2FA 的关系**：当前 TotpService 是纯算法实现，无外部依赖。放在 Identity/Services/ 或保留在 `app/Services/` 均可。建议移入 Identity。
5. **旧 Auth/User/Permission 模块的清理**：迁移完成后，旧模块目录是否需要保留过渡期，还是直接删除？建议保留 module.json 标记为 `is_active: false` 一个版本后清理。
