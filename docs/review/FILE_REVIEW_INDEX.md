# فهرس ملفات الكورس والفرونت

الفهرس التالي مستخرج آليًا من الملفات، لتحديد مواضع الكود والاعتماديات والحقول قبل الرجوع إلى النص الكامل. الشرح والتحليل في `PROFESSOR_STYLE.md` و`COURSE_FINDINGS.md` و`NEXORA_REVIEW.md`. أسماء الدوال والعلاقات مأخوذة بتعابير نمطية؛ بعض النتائج قد تكون داخل تعليقات ولا تحل محل قراءة الملف.

كل مسار في قسمي الكورس والحزمتين نسبي إلى `reference/balqis-course/balqis-main/balqis-main`. مسارات الفرونت نسبية إلى المجلد الخارجي المعتمد.

## ملفات مشروع الكورس

| الملف | الأسطر | المحتويات المفهرسة |
| --- | --- | --- |
| `.editorconfig` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `.env.example` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `.gitattributes` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `.gitignore` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `README.md` | 59 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `app/Actions/Fortify/CreateNewUser.php` | 43 | تعريفات: CreateNewUser؛ دوال: create |
| `app/Actions/Fortify/PasswordValidationRules.php` | 19 | تعريفات: PasswordValidationRules؛ دوال: passwordRules |
| `app/Actions/Fortify/ResetUserPassword.php` | 32 | تعريفات: ResetUserPassword؛ دوال: reset |
| `app/Actions/Fortify/UpdateUserPassword.php` | 35 | تعريفات: UpdateUserPassword؛ دوال: update |
| `app/Actions/Fortify/UpdateUserProfileInformation.php` | 61 | تعريفات: UpdateUserProfileInformation؛ دوال: update, updateVerifiedUser |
| `app/Http/Controllers/Api/V1/ProductController.php` | 84 | تعريفات: ProductController؛ دوال: index, show, validateProductData, store, destroy, update |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | 47 | تعريفات: AuthenticatedSessionController؛ دوال: create, store, destroy؛ واجهات: auth.login |
| `app/Http/Controllers/Auth/ConfirmablePasswordController.php` | 40 | تعريفات: ConfirmablePasswordController؛ دوال: show, store؛ واجهات: auth.confirm-password |
| `app/Http/Controllers/Auth/EmailVerificationNotificationController.php` | 24 | تعريفات: EmailVerificationNotificationController؛ دوال: store |
| `app/Http/Controllers/Auth/EmailVerificationPromptController.php` | 21 | تعريفات: EmailVerificationPromptController؛ دوال: __invoke؛ واجهات: auth.verify-email |
| `app/Http/Controllers/Auth/NewPasswordController.php` | 63 | تعريفات: NewPasswordController؛ دوال: create, store؛ واجهات: auth.reset-password |
| `app/Http/Controllers/Auth/PasswordController.php` | 29 | تعريفات: PasswordController؛ دوال: update |
| `app/Http/Controllers/Auth/PasswordResetLinkController.php` | 45 | تعريفات: PasswordResetLinkController؛ دوال: create, store؛ واجهات: auth.forgot-password |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | 51 | تعريفات: RegisteredUserController؛ دوال: create, store؛ واجهات: auth.register |
| `app/Http/Controllers/Auth/VerifyEmailController.php` | 27 | تعريفات: VerifyEmailController؛ دوال: __invoke |
| `app/Http/Controllers/Controller.php` | 8 | تعريفات: Controller |
| `app/Http/Controllers/Dashboard/AdminsController.php` | 97 | تعريفات: AdminsController؛ دوال: index, roles, create, validated, store, edit, update, destroy؛ واجهات: dashboard.pages.admins.index, dashboard.pages.admins.create, dashboard.pages.admins.edit |
| `app/Http/Controllers/Dashboard/CategoriesController.php` | 100 | تعريفات: CategoriesController؛ دوال: index, create, store, edit, update, show, destroy, products؛ قدرات: category.view, category.create, category.update, category.delete, category.products؛ واجهات: dashboard.pages.categories.index, dashboard.pages.categories.create, dashboard.pages.categories.edit, dashboard.pages.categories.show, dashboard.pages.categories.products |
| `app/Http/Controllers/Dashboard/DashboardController.php` | 15 | تعريفات: DashboardController؛ دوال: index؛ واجهات: dashboard.pages.index |
| `app/Http/Controllers/Dashboard/Hr/HrBonusesController.php` | 104 | تعريفات: HrBonusesController؛ دوال: index, employeeOptions, create, validated, store, show, edit, update, destroy؛ واجهات: dashboard.pages.hr.bonuses.index, dashboard.pages.hr.bonuses.create, dashboard.pages.hr.bonuses.show, dashboard.pages.hr.bonuses.edit |
| `app/Http/Controllers/Dashboard/Hr/HrDeducationController.php` | 70 | تعريفات: HrDeducationController؛ دوال: index, employeeOptions, validated, create, store, edit, update, destroy, show؛ واجهات: dashboard.pages.hr.deducations.index, dashboard.pages.hr.deducations.create, dashboard.pages.hr.deducations.edit, dashboard.pages.hr.deducations.show |
| `app/Http/Controllers/Dashboard/Hr/HrPayrollsController.php` | 87 | تعريفات: HrPayrollsController؛ دوال: index, employeeOptions, create, validated, edit, splitPeriod, store؛ واجهات: dashboard.pages.hr.payrolls.index, dashboard.pages.hr.payrolls.create, dashboard.pages.hr.payrolls.edit |
| `app/Http/Controllers/Dashboard/HrController.php` | 22 | تعريفات: HrController؛ دوال: index؛ قدرات: hr.view؛ واجهات: dashboard.pages.hr.index |
| `app/Http/Controllers/Dashboard/HrDepartmentsController.php` | 60 | تعريفات: HrDepartmentsController؛ دوال: index, create, validated, show, store, edit, update, destroy؛ واجهات: dashboard.pages.hr.departments.index, dashboard.pages.hr.departments.create, dashboard.pages.hr.departments.show, dashboard.pages.hr.departments.edit |
| `app/Http/Controllers/Dashboard/HrEmployeesController.php` | 88 | تعريفات: HrEmployeesController؛ دوال: index, departmentOptions, create, store, edit, show, update, destroy؛ واجهات: dashboard.pages.hr.employees.index, dashboard.pages.hr.employees.create, dashboard.pages.hr.employees.edit, dashboard.pages.hr.employees.show |
| `app/Http/Controllers/Dashboard/HrLeaveRequestController.php` | 92 | تعريفات: HrLeaveRequestController؛ دوال: index, employeeOptions, create, validated, store, edit, update, destroy, approve, reject, show؛ واجهات: dashboard.pages.hr.leaves.index, dashboard.pages.hr.leaves.create, dashboard.pages.hr.leaves.edit, dashboard.pages.hr.leaves.show |
| `app/Http/Controllers/Dashboard/ProductsController.php` | 91 | تعريفات: ProductsController؛ دوال: index, create, store, edit, update, destroy؛ قدرات: product.view, product.create, product.update, product.delete؛ واجهات: dashboard.pages.products.index, dashboard.pages.products.create, dashboard.pages.products.edit |
| `app/Http/Controllers/Dashboard/StoreController.php` | 78 | تعريفات: StoreController؛ دوال: index, create, store, edit, update, destroy؛ واجهات: dashboard.pages.stores.index, dashboard.pages.stores.create, dashboard.pages.stores.edit |
| `app/Http/Controllers/Dashboard/TwoFactorAuthenticatableController.php` | 19 | تعريفات: TwoFactorAuthenticatableController؛ دوال: index؛ واجهات: dashboard.pages.two-factor-auth |
| `app/Http/Controllers/Front/HomeController.php` | 29 | تعريفات: HomeController؛ دوال: index؛ واجهات: front.pages.index |
| `app/Http/Controllers/ProfileController.php` | 60 | تعريفات: ProfileController؛ دوال: edit, update, destroy؛ واجهات: profile.edit |
| `app/Http/Controllers/RolePermession/RoleController.php` | 139 | تعريفات: RoleController؛ دوال: index, create, store, edit, update, destroy, validated, groupAbilities؛ قدرات: roles.view, roles.create, roles.update, roles.delete؛ واجهات: dashboard.pages.roles.index, dashboard.pages.roles.create, dashboard.pages.roles.edit |
| `app/Http/Controllers/RolePermession/UserRoleController.php` | 73 | تعريفات: UserRoleController؛ دوال: index, update, userModel؛ قدرات: roles.update؛ واجهات: dashboard.pages.roles.users |
| `app/Http/Controllers/User/DashboardController.php` | 18 | تعريفات: DashboardController؛ دوال: index؛ واجهات: user.pages.index |
| `app/Http/Controllers/User/ProductController.php` | 75 | تعريفات: ProductController؛ دوال: index, create, store, edit, destroy؛ واجهات: user.pages.product.index, user.pages.product.create, user.pages.product.edit |
| `app/Http/Controllers/User/StoreController.php` | 71 | تعريفات: StoreController؛ دوال: create, edit, store, update؛ واجهات: user.pages.store.create, user.pages.store.edit |
| `app/Http/Controllers/User/TeamController.php` | 72 | تعريفات: TeamController؛ دوال: index, create, store, edit, show, update؛ واجهات: user.pages.team.index, user.pages.team.create, user.pages.team.edit, user.pages.team.show |
| `app/Http/Controllers/User/TwoFactorAuthenticationController.php` | 19 | تعريفات: TwoFactorAuthenticationController؛ دوال: index؛ واجهات: user.pages.two-factor-auth |
| `app/Http/Middleware/UserHasStore.php` | 27 | تعريفات: UserHasStore؛ دوال: handle |
| `app/Http/Requests/Auth/LoginRequest.php` | 86 | تعريفات: LoginRequest؛ دوال: authorize, rules, authenticate, ensureIsNotRateLimited, throttleKey |
| `app/Http/Requests/ProfileUpdateRequest.php` | 31 | تعريفات: ProfileUpdateRequest؛ دوال: rules |
| `app/Models/Admin.php` | 14 | تعريفات: Admin |
| `app/Models/Category.php` | 27 | تعريفات: Category؛ دوال: getTranslatableAttributes, products |
| `app/Models/HrBonus.php` | 22 | تعريفات: HrBonus؛ دوال: employee |
| `app/Models/HrDeducation.php` | 24 | تعريفات: HrDeducation؛ دوال: employee |
| `app/Models/HrDepartment.php` | 19 | تعريفات: HrDepartment؛ دوال: employees |
| `app/Models/HrEmployee.php` | 35 | تعريفات: HrEmployee؛ دوال: department, bonuses, deductions |
| `app/Models/HrLeaveRequest.php` | 32 | تعريفات: HrLeaveRequest؛ دوال: employee, calculateDays |
| `app/Models/HrPayroll.php` | 69 | تعريفات: HrPayroll؛ دوال: employee, period, isPaid, totalsFor |
| `app/Models/Product.php` | 35 | تعريفات: Product؛ دوال: getTranslatableAttributes, category, store |
| `app/Models/Store.php` | 26 | تعريفات: Store؛ دوال: products, users |
| `app/Models/User.php` | 59 | تعريفات: User؛ دوال: casts, store, hasStore |
| `app/Providers/AppServiceProvider.php` | 24 | تعريفات: AppServiceProvider؛ دوال: register, boot |
| `app/Providers/FortifyServiceProvider.php` | 79 | تعريفات: FortifyServiceProvider؛ دوال: register, boot |
| `app/View/Components/AppLayout.php` | 17 | تعريفات: AppLayout؛ دوال: render؛ واجهات: layouts.app |
| `app/View/Components/GuestLayout.php` | 17 | تعريفات: GuestLayout؛ دوال: render؛ واجهات: layouts.guest |
| `app/View/Components/Nav.php` | 37 | تعريفات: Nav؛ دوال: __construct, render؛ واجهات: components.nav |
| `app/View/Components/UserNav.php` | 27 | تعريفات: UserNav؛ دوال: __construct, render؛ واجهات: components.user-nav |
| `artisan` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `bootstrap/app.php` | 24 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `bootstrap/providers.php` | 6 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `composer.json` | 97 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/app.php` | 126 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/auth.php` | 131 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/cache.php` | 117 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/database.php` | 184 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/filesystems.php` | 80 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/fortify.php` | 181 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/logging.php` | 132 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/mail.php` | 118 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/multira.php` | 170 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/nav.php` | 55 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/queue.php` | 129 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/role-permession.php` | 106 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/sanctum.php` | 87 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/services.php` | 38 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/session.php` | 217 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `config/user-nav.php` | 33 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `database/.gitignore` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `database/factories/UserFactory.php` | 45 | تعريفات: UserFactory؛ دوال: definition, unverified |
| `database/migrations/0001_01_01_000000_create_users_table.php` | 52 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/0001_01_01_000001_create_cache_table.php` | 35 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/0001_01_01_000002_create_jobs_table.php` | 57 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2025_01_01_000001_create_mrp_roles_table.php` | 28 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2025_01_01_000002_create_mrp_role_abilities_table.php` | 31 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2025_01_01_000003_create_mrp_role_user_table.php` | 38 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_07_01_182114_create_categories_table.php` | 30 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_16_170906_create_stores_table.php` | 30 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_16_171244_create_products_table.php` | 36 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_16_181330_add_store_id_to_users_table.php` | 29 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_16_182237_create_admins_table.php` | 45 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_28_174708_add_two_factor_columns_to_users_table.php` | 42 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_08_28_174709_create_passkeys_table.php` | 35 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_07_180151_create_hr_departments_table.php` | 30 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_12_173350_create_hr_employees_table.php` | 37 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_12_182815_create_hr_leave_requests_table.php` | 36 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_14_182218_create_hr_bonuses_table.php` | 33 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_21_172004_create_hr_deducations_table.php` | 33 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_09_21_181211_create_hr_payrolls_table.php` | 38 | تعريفات: extends؛ دوال: up, down |
| `database/migrations/2026_10_31_183409_create_personal_access_tokens_table.php` | 33 | تعريفات: extends؛ دوال: up, down |
| `database/seeders/AdminSeeder.php` | 25 | تعريفات: AdminSeeder؛ دوال: run |
| `database/seeders/CategorySeeder.php` | 32 | تعريفات: CategorySeeder؛ دوال: run |
| `database/seeders/DatabaseSeeder.php` | 28 | تعريفات: DatabaseSeeder؛ دوال: run |
| `database/seeders/ProductSeeder.php` | 46 | تعريفات: ProductSeeder؛ دوال: run |
| `database/seeders/StoreSeeder.php` | 27 | تعريفات: StoreSeeder؛ دوال: run |
| `database/seeders/UserSeeder.php` | 28 | تعريفات: UserSeeder؛ دوال: run |
| `lang/ar/website.php` | 10 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `lang/en.json` | 9 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `lang/en/website.php` | 10 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `package.json` | 21 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `phpunit.xml` | 36 | حقول: Unit, Feature, APP_ENV, APP_MAINTENANCE_DRIVER, BCRYPT_ROUNDS, BROADCAST_CONNECTION, CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_URL, MAIL_MAILER, QUEUE_CONNECTION, SESSION_DRIVER, PULSE_ENABLED, TELESCOPE_ENABLED, NIGHTWATCH_ENABLED |
| `postcss.config.js` | 6 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/css/app.css` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/js/app.js` | 7 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/js/bootstrap.js` | 4 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/js/vendor/melbedran-role-permession/index.js` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/js/vendor/melbedran-role-permession/plugin.js` | 35 | دوال: createRolePermessionPlugin |
| `resources/js/vendor/melbedran-role-permession/usePermissions.js` | 25 | دوال: usePermissions |
| `resources/views/auth/confirm-password.blade.php` | 27 | حقول: password |
| `resources/views/auth/forgot-password.blade.php` | 25 | حقول: email |
| `resources/views/auth/login.blade.php` | 51 | حقول: email, password, remember |
| `resources/views/auth/register.blade.php` | 52 | حقول: name, email, password, password_confirmation |
| `resources/views/auth/reset-password.blade.php` | 39 | حقول: token, email, password, password_confirmation |
| `resources/views/auth/two-factor-challenge.blade.php` | 88 | حقول: code, recovery_code |
| `resources/views/auth/verify-email.blade.php` | 31 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/application-logo.blade.php` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/auth-session-status.blade.php` | 7 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/danger-button.blade.php` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/dropdown-link.blade.php` | 1 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/dropdown.blade.php` | 35 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/flash-message.blade.php` | 5 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/form/input.blade.php` | 19 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/form/select.blade.php` | 27 | حقول: {{ $name }} |
| `resources/views/components/input-error.blade.php` | 9 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/input-label.blade.php` | 5 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/modal.blade.php` | 78 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/nav-link.blade.php` | 11 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/nav.blade.php` | 14 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/primary-button.blade.php` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/responsive-nav-link.blade.php` | 11 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/secondary-button.blade.php` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/text-input.blade.php` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/components/user-nav.blade.php` | 14 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/dashboard.blade.php` | 17 | حقول: header |
| `resources/views/dashboard/pages/admins/_form.blade.php` | 57 | حقول: name, email, password, password_confirmation, status, super_admin, roles[] |
| `resources/views/dashboard/pages/admins/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.admins._form |
| `resources/views/dashboard/pages/admins/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.admins._form |
| `resources/views/dashboard/pages/admins/index.blade.php` | 81 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/admins/show.blade.php` | 41 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/categories/_form.blade.php` | 60 | حقول: name, description, status |
| `resources/views/dashboard/pages/categories/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.categories._form |
| `resources/views/dashboard/pages/categories/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.categories._form |
| `resources/views/dashboard/pages/categories/index.blade.php` | 180 | قالب وأجزاء: layouts.dashboard.index؛ قدرات: category.create, category.show, category.update, category.products, category.delete؛ حقول: name, status |
| `resources/views/dashboard/pages/categories/products.blade.php` | 101 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/categories/show.blade.php` | 41 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/_menu.blade.php` | 13 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/dashboard/pages/hr/bonuses/_form.blade.php` | 46 | حقول: employee_id, title, type, amount, date, note |
| `resources/views/dashboard/pages/hr/bonuses/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.bonuses._form |
| `resources/views/dashboard/pages/hr/bonuses/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.bonuses._form |
| `resources/views/dashboard/pages/hr/bonuses/index.blade.php` | 187 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/bonuses/show.blade.php` | 63 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/deducations/_form.blade.php` | 48 | حقول: employee_id, title, type, amount, date, note |
| `resources/views/dashboard/pages/hr/deducations/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.deducations._form |
| `resources/views/dashboard/pages/hr/deducations/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.deducations._form |
| `resources/views/dashboard/pages/hr/deducations/index.blade.php` | 185 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/deducations/show.blade.php` | 63 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/departments/_form.blade.php` | 31 | حقول: name, description, status |
| `resources/views/dashboard/pages/hr/departments/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.departments._form |
| `resources/views/dashboard/pages/hr/departments/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.departments._form |
| `resources/views/dashboard/pages/hr/departments/index.blade.php` | 167 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/departments/show.blade.php` | 42 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/employees/_form.blade.php` | 78 | حقول: hire_date, name, email, phone, job_title, department_id, salary, address, notes, status |
| `resources/views/dashboard/pages/hr/employees/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.employees._form |
| `resources/views/dashboard/pages/hr/employees/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.employees._form |
| `resources/views/dashboard/pages/hr/employees/index.blade.php` | 175 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/employees/show.blade.php` | 75 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/index.blade.php` | 68 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu |
| `resources/views/dashboard/pages/hr/leaves/_form.blade.php` | 60 | دوال: syncEndDateMin؛ حقول: employee_id, type, start_date, end_date, reason |
| `resources/views/dashboard/pages/hr/leaves/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.leaves._form |
| `resources/views/dashboard/pages/hr/leaves/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.leaves._form |
| `resources/views/dashboard/pages/hr/leaves/index.blade.php` | 199 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/leaves/show.blade.php` | 93 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/hr/payrolls/_form.blade.php` | 34 | حقول: employee_id, period, note |
| `resources/views/dashboard/pages/hr/payrolls/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.payrolls._form |
| `resources/views/dashboard/pages/hr/payrolls/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr.payrolls._form |
| `resources/views/dashboard/pages/hr/payrolls/index.blade.php` | 181 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.hr._menu؛ حقول: name, status |
| `resources/views/dashboard/pages/hr/payrolls/show.blade.php` | 63 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/index.blade.php` | 173 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/products/_form.blade.php` | 50 | حقول: name, description, status, category_id, store_id, price |
| `resources/views/dashboard/pages/products/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.products._form |
| `resources/views/dashboard/pages/products/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.products._form |
| `resources/views/dashboard/pages/products/index.blade.php` | 199 | قالب وأجزاء: layouts.dashboard.index؛ قدرات: product.create, product.update, product.delete؛ حقول: name, status, category_id, store_id |
| `resources/views/dashboard/pages/products/show.blade.php` | 41 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/roles/_form.blade.php` | 50 | حقول: name, abilities[{{ $code }}] |
| `resources/views/dashboard/pages/roles/_styles.blade.php` | 84 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/dashboard/pages/roles/create.blade.php` | 25 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.roles._styles, dashboard.pages.roles._form |
| `resources/views/dashboard/pages/roles/edit.blade.php` | 26 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.roles._styles, dashboard.pages.roles._form |
| `resources/views/dashboard/pages/roles/index.blade.php` | 65 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.roles._styles؛ قدرات: roles.update, roles.create, roles.delete |
| `resources/views/dashboard/pages/roles/users.blade.php` | 78 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.roles._styles؛ حقول: q, roles[] |
| `resources/views/dashboard/pages/stores/_form.blade.php` | 31 | حقول: name, description, status |
| `resources/views/dashboard/pages/stores/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.stores._form |
| `resources/views/dashboard/pages/stores/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.index, dashboard.pages.stores._form |
| `resources/views/dashboard/pages/stores/index.blade.php` | 165 | قالب وأجزاء: layouts.dashboard.index؛ حقول: name, status |
| `resources/views/dashboard/pages/stores/show.blade.php` | 41 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/dashboard/pages/two-factor-auth.blade.php` | 58 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/front/auth/confirm-password.blade.php` | 27 | حقول: password |
| `resources/views/front/auth/forgot-password.blade.php` | 25 | حقول: email |
| `resources/views/front/auth/login.blade.php` | 49 | حقول: email, password, remember |
| `resources/views/front/auth/register.blade.php` | 52 | حقول: name, email, password, password_confirmation |
| `resources/views/front/auth/reset-password.blade.php` | 39 | حقول: token, email, password, password_confirmation |
| `resources/views/front/auth/two-factor-challenge.blade.php` | 88 | حقول: code, recovery_code |
| `resources/views/front/auth/verify-email.blade.php` | 31 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/front/pages/index.blade.php` | 46 | قالب وأجزاء: layouts.website.front, front.products.products-card |
| `resources/views/front/products/products-card.blade.php` | 21 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/layouts/app.blade.php` | 36 | قالب وأجزاء: layouts.navigation؛ حقول: viewport, csrf-token |
| `resources/views/layouts/dashboard/index.blade.php` | 246 | حقول: viewport |
| `resources/views/layouts/dashboard/user.blade.php` | 244 | حقول: viewport |
| `resources/views/layouts/guest.blade.php` | 30 | حقول: viewport, csrf-token |
| `resources/views/layouts/navigation.blade.php` | 100 | حقول: trigger, content |
| `resources/views/layouts/website/front.blade.php` | 161 | دوال: save, find, card, draw, drawCart, toast, route, say؛ حقول: viewport |
| `resources/views/profile/edit.blade.php` | 29 | قالب وأجزاء: profile.partials.update-profile-information-form, profile.partials.update-password-form, profile.partials.delete-user-form؛ حقول: header |
| `resources/views/profile/partials/delete-user-form.blade.php` | 55 | حقول: confirm-user-deletion, password |
| `resources/views/profile/partials/update-password-form.blade.php` | 48 | حقول: current_password, password, password_confirmation |
| `resources/views/profile/partials/update-profile-information-form.blade.php` | 64 | حقول: name, email |
| `resources/views/user/pages/index.blade.php` | 173 | قالب وأجزاء: layouts.dashboard.user |
| `resources/views/user/pages/product/_form.blade.php` | 44 | حقول: name, description, status, category_id, price |
| `resources/views/user/pages/product/create.blade.php` | 31 | قالب وأجزاء: layouts.dashboard.user, user.pages.product._form |
| `resources/views/user/pages/product/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.user, user.pages.product._form |
| `resources/views/user/pages/product/index.blade.php` | 175 | قالب وأجزاء: layouts.dashboard.user؛ حقول: name, status |
| `resources/views/user/pages/product/show.blade.php` | 41 | قالب وأجزاء: layouts.dashboard.index |
| `resources/views/user/pages/store/_form.blade.php` | 26 | حقول: name, description, status |
| `resources/views/user/pages/store/create.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.user, user.pages.store._form |
| `resources/views/user/pages/store/edit.blade.php` | 34 | قالب وأجزاء: layouts.dashboard.user, user.pages.store._form |
| `resources/views/user/pages/team/_form.blade.php` | 22 | حقول: name, email, password, password_confirmation |
| `resources/views/user/pages/team/create.blade.php` | 32 | قالب وأجزاء: layouts.dashboard.user, user.pages.team._form |
| `resources/views/user/pages/team/edit.blade.php` | 33 | قالب وأجزاء: layouts.dashboard.user, user.pages.team._form |
| `resources/views/user/pages/team/index.blade.php` | 165 | قالب وأجزاء: layouts.dashboard.user؛ حقول: name, status |
| `resources/views/user/pages/team/show.blade.php` | 40 | قالب وأجزاء: layouts.dashboard.user |
| `resources/views/user/pages/two-factor-auth.blade.php` | 58 | قالب وأجزاء: layouts.dashboard.user |
| `resources/views/vendor/role-permession/components/can.blade.php` | 25 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `resources/views/vendor/role-permession/layouts/ui.blade.php` | 188 | حقول: viewport, csrf-token |
| `resources/views/vendor/role-permession/users/index.blade.php` | 75 | قالب وأجزاء: role-permession::layouts.ui؛ حقول: q, roles[] |
| `resources/views/welcome.blade.php` | 277 | حقول: viewport |
| `routes/api.php` | 13 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/auth.php` | 59 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/console.php` | 8 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/dashboard.php` | 74 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/role-permession.php` | 24 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/user.php` | 45 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `routes/web.php` | 27 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `tailwind.config.js` | 21 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `tests/Feature/Auth/AuthenticationTest.php` | 54 | تعريفات: AuthenticationTest؛ دوال: test_login_screen_can_be_rendered, test_users_can_authenticate_using_the_login_screen, test_users_can_not_authenticate_with_invalid_password, test_users_can_logout |
| `tests/Feature/Auth/EmailVerificationTest.php` | 58 | تعريفات: EmailVerificationTest؛ دوال: test_email_verification_screen_can_be_rendered, test_email_can_be_verified, test_email_is_not_verified_with_invalid_hash |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | 44 | تعريفات: PasswordConfirmationTest؛ دوال: test_confirm_password_screen_can_be_rendered, test_password_can_be_confirmed, test_password_is_not_confirmed_with_invalid_password |
| `tests/Feature/Auth/PasswordResetTest.php` | 73 | تعريفات: PasswordResetTest؛ دوال: test_reset_password_link_screen_can_be_rendered, test_reset_password_link_can_be_requested, test_reset_password_screen_can_be_rendered, test_password_can_be_reset_with_valid_token |
| `tests/Feature/Auth/PasswordUpdateTest.php` | 51 | تعريفات: PasswordUpdateTest؛ دوال: test_password_can_be_updated, test_correct_password_must_be_provided_to_update_password |
| `tests/Feature/Auth/RegistrationTest.php` | 31 | تعريفات: RegistrationTest؛ دوال: test_registration_screen_can_be_rendered, test_new_users_can_register |
| `tests/Feature/ExampleTest.php` | 19 | تعريفات: ExampleTest؛ دوال: test_the_application_returns_a_successful_response |
| `tests/Feature/ProfileTest.php` | 99 | تعريفات: ProfileTest؛ دوال: test_profile_page_is_displayed, test_profile_information_can_be_updated, test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged, test_user_can_delete_their_account, test_correct_password_must_be_provided_to_delete_account |
| `tests/TestCase.php` | 10 | تعريفات: TestCase |
| `tests/Unit/ExampleTest.php` | 16 | تعريفات: ExampleTest؛ دوال: test_that_true_is_true |
| `vite.config.js` | 11 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |

## مكتبتا الأستاذ

| الملف | الأسطر | المحتويات المفهرسة |
| --- | --- | --- |
| `vendor/melbedran/multira/.gitignore` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/LICENSE` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/README.md` | 243 | تعريفات: Post؛ دوال: getTranslatableAttributes؛ حقول: title, body |
| `vendor/melbedran/multira/composer.json` | 69 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/config/multira.php` | 168 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/phpunit.xml` | 16 | حقول: Multira, APP_KEY, APP_ENV |
| `vendor/melbedran/multira/resources/views/switcher.blade.php` | 10 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/resources/views/translations.blade.php` | 93 | حقول: {{ $inputName }}, locale |
| `vendor/melbedran/multira/routes/web.php` | 16 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/multira/src/Console/InstallCommand.php` | 74 | تعريفات: InstallCommand, Post؛ دوال: handle, getTranslatableAttributes |
| `vendor/melbedran/multira/src/Exceptions/UnsupportedLocaleException.php` | 9 | تعريفات: UnsupportedLocaleException |
| `vendor/melbedran/multira/src/Facades/Multira.php` | 49 | تعريفات: Multira؛ دوال: getFacadeAccessor |
| `vendor/melbedran/multira/src/Http/Controllers/LocaleController.php` | 27 | تعريفات: LocaleController؛ دوال: switch |
| `vendor/melbedran/multira/src/Http/Controllers/TranslationController.php` | 171 | تعريفات: TranslationController؛ دوال: update, destroy, redirectWithTranslations, backWithError, resolveAllFieldTranslations, makeModelInstance |
| `vendor/melbedran/multira/src/Middleware/LocaleCookieRedirect.php` | 45 | تعريفات: LocaleCookieRedirect؛ دوال: handle |
| `vendor/melbedran/multira/src/Middleware/LocaleSessionRedirect.php` | 41 | تعريفات: LocaleSessionRedirect؛ دوال: handle |
| `vendor/melbedran/multira/src/Middleware/LocaleViewPath.php` | 23 | تعريفات: LocaleViewPath؛ دوال: handle |
| `vendor/melbedran/multira/src/Middleware/MultiraRedirectFilter.php` | 34 | تعريفات: MultiraRedirectFilter؛ دوال: handle |
| `vendor/melbedran/multira/src/Middleware/MultiraRoutes.php` | 22 | تعريفات: MultiraRoutes؛ دوال: handle |
| `vendor/melbedran/multira/src/Multira.php` | 480 | تعريفات: Multira؛ دوال: __construct, setLocale, routes, getCurrentLocale, getDefaultLocale, getSupportedLocales, setSupportedLocales, getLocalesOrder, getSupportedLanguagesKeys, checkLocaleInSupportedLocales, getCurrentLocaleName, getCurrentLocaleNative, getCurrentLocaleNativeReading, getCurrentLocaleDirection, getCurrentLocaleScript, getCurrentLocaleRegional, hideDefaultLocaleInURL, isHiddenDefault, localizeURL, getLocalizedURL, getNonLocalizedURL, getLocalesMapping, getLocaleFromMapping, getInversedLocaleFromMapping, transRoute, setRouteName, getTargetLocales, getSourceLocale, sessionKey, cookieName, cookieMinutes, shouldIgnoreUrl, shouldIgnoreMethod, localeMeta, negotiateLocale, sessionLocale, applyLocale, stripLocaleFromPath, parseUrl, assembleUrl, pathMatches, request |
| `vendor/melbedran/multira/src/MultiraServiceProvider.php` | 108 | تعريفات: MultiraServiceProvider؛ دوال: register, boot, registerMiddleware, registerViews, registerRoutes, registerPublishing, registerCommands |
| `vendor/melbedran/multira/src/Support/JsonTranslationStore.php` | 152 | تعريفات: JsonTranslationStore؛ دوال: get, put, forget, rename, all, forText, forgetCache, cleanKey, read, write, path, cacheKey, targetLocales |
| `vendor/melbedran/multira/src/Support/LocaleCatalog.php` | 77 | تعريفات: LocaleCatalog؛ دوال: all, get |
| `vendor/melbedran/multira/src/Traits/Translatable.php` | 191 | تعريفات: Translatable؛ دوال: bootTranslatable, getTranslatableAttributes, getTranslation, hasTranslationFor, isVisibleForLocale, getTranslationStatus, getLocalizedValue, scopeVisibleForLocale, getTranslationFromJson, addTranslationToJson, removeTranslationFromJson, renameTranslationKey, deleteTranslationsFromJson, translationsForText, resolveTranslationsForField, resolveAllTranslations, multiraStore, multiraSourceLocale, multiraTargetLocales |
| `vendor/melbedran/multira/src/View/Components/Switcher.php` | 25 | تعريفات: Switcher؛ دوال: __construct, render؛ واجهات: multira::switcher |
| `vendor/melbedran/multira/src/View/Components/Translations.php` | 68 | تعريفات: Translations؛ دوال: __construct, render, resolveTranslations, defaultLabel؛ واجهات: multira::translations |
| `vendor/melbedran/multira/src/helpers.php` | 17 | دوال: multira, localized_url |
| `vendor/melbedran/multira/tests/JsonTranslationStoreTest.php` | 67 | تعريفات: JsonTranslationStoreTest؛ دوال: setUp, tearDown, test_it_stores_and_reads_a_translation, test_it_renames_a_translation_key, test_it_deletes_a_translation, test_it_cleans_html_from_keys, langPath |
| `vendor/melbedran/multira/tests/MultiraTest.php` | 103 | تعريفات: MultiraTest؛ دوال: test_it_detects_locale_from_the_first_url_segment, test_it_returns_supported_locales_from_the_catalog, test_it_builds_a_localized_url, test_it_hides_the_default_locale_when_configured, test_it_strips_the_locale_from_a_url, test_it_rejects_unsupported_locales, test_it_reports_rtl_for_arabic, test_check_locale_helper_matches_mcamara, setRequestUrl |
| `vendor/melbedran/multira/tests/TestCase.php` | 34 | تعريفات: TestCase؛ دوال: getPackageProviders, getPackageAliases, defineEnvironment |
| `vendor/melbedran/multira/tests/TranslatableTest.php` | 77 | تعريفات: TranslatableTest, FakePost؛ دوال: setUp, tearDown, test_it_returns_the_database_value_for_the_source_locale, test_it_reads_json_translations_and_falls_back_to_source, test_it_reports_translation_status, langPath, getTranslatableAttributes |
| `vendor/melbedran/role-permession/.gitignore` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/LICENSE` | — | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/README.md` | 193 | تعريفات: User؛ قدرات: users.view |
| `vendor/melbedran/role-permession/composer.json` | 53 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/config/role-permession.php` | 66 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/database/migrations/2025_01_01_000001_create_mrp_roles_table.php` | 28 | تعريفات: extends؛ دوال: up, down |
| `vendor/melbedran/role-permession/database/migrations/2025_01_01_000002_create_mrp_role_abilities_table.php` | 31 | تعريفات: extends؛ دوال: up, down |
| `vendor/melbedran/role-permession/database/migrations/2025_01_01_000003_create_mrp_role_user_table.php` | 38 | تعريفات: extends؛ دوال: up, down |
| `vendor/melbedran/role-permession/resources/js/index.js` | 3 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/resources/js/plugin.js` | 35 | دوال: createRolePermessionPlugin |
| `vendor/melbedran/role-permession/resources/js/usePermissions.js` | 25 | دوال: usePermissions |
| `vendor/melbedran/role-permession/resources/views/components/can.blade.php` | 25 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/resources/views/layouts/ui.blade.php` | 188 | حقول: viewport, csrf-token |
| `vendor/melbedran/role-permession/resources/views/roles/_form.blade.php` | 50 | حقول: name, abilities[{{ $code }}] |
| `vendor/melbedran/role-permession/resources/views/roles/create.blade.php` | 24 | قالب وأجزاء: role-permession::layouts.ui, role-permession::roles._form |
| `vendor/melbedran/role-permession/resources/views/roles/edit.blade.php` | 25 | قالب وأجزاء: role-permession::layouts.ui, role-permession::roles._form |
| `vendor/melbedran/role-permession/resources/views/roles/index.blade.php` | 57 | قالب وأجزاء: role-permession::layouts.ui؛ قدرات: roles.create, roles.update, roles.delete |
| `vendor/melbedran/role-permession/resources/views/users/index.blade.php` | 75 | قالب وأجزاء: role-permession::layouts.ui؛ حقول: q, roles[] |
| `vendor/melbedran/role-permession/routes/web.php` | 24 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/melbedran/role-permession/src/Concerns/HasRoles.php` | 80 | تعريفات: HasRoles؛ دوال: roles, hasAbility, hasAnyAbility, hasAllAbilities, allowedAbilities, isRolePermessionSuperAdmin |
| `vendor/melbedran/role-permession/src/Console/InstallCommand.php` | 87 | تعريفات: InstallCommand؛ دوال: handle, publishMarker |
| `vendor/melbedran/role-permession/src/Console/UninstallCommand.php` | 137 | تعريفات: UninstallCommand؛ دوال: handle, deleteIfExists, deleteDirectoryIfExists, deletePublishedMigrations, dropPackageTables |
| `vendor/melbedran/role-permession/src/Facades/RolePermession.php` | 25 | تعريفات: RolePermession؛ دوال: getFacadeAccessor |
| `vendor/melbedran/role-permession/src/Http/Controllers/RoleController.php` | 139 | تعريفات: RoleController؛ دوال: index, create, store, edit, update, destroy, validated, groupAbilities؛ قدرات: roles.view, roles.create, roles.update, roles.delete؛ واجهات: role-permession::roles.index, role-permession::roles.create, role-permession::roles.edit |
| `vendor/melbedran/role-permession/src/Http/Controllers/UserRoleController.php` | 73 | تعريفات: UserRoleController؛ دوال: index, update, userModel؛ قدرات: roles.update؛ واجهات: role-permession::users.index |
| `vendor/melbedran/role-permession/src/Models/Role.php` | 84 | تعريفات: Role؛ دوال: getTable, createWithAbilities, updateWithAbilities, abilities, users, abilityModel |
| `vendor/melbedran/role-permession/src/Models/RoleAbility.php` | 30 | تعريفات: RoleAbility؛ دوال: getTable, role |
| `vendor/melbedran/role-permession/src/RolePermessionServiceProvider.php` | 137 | تعريفات: RolePermessionServiceProvider؛ دوال: register, boot, syncLegacyAbilitiesConfig, registerBladeDirectives |
| `vendor/melbedran/role-permession/src/Support/AbilityManager.php` | 140 | تعريفات: AbilityManager؛ دوال: catalog, codes, userAllows, resolveForUser, inertiaAuth, filterNav, registerGates |
| `vendor/melbedran/role-permession/stubs/UserHasRoles.stub` | — | تعريفات: User |
| `vendor/melbedran/role-permession/stubs/controllers/RoleController.php` | 139 | تعريفات: RoleController؛ دوال: index, create, store, edit, update, destroy, validated, groupAbilities؛ قدرات: roles.view, roles.create, roles.update, roles.delete؛ واجهات: role-permession::roles.index, role-permession::roles.create, role-permession::roles.edit |
| `vendor/melbedran/role-permession/stubs/controllers/UserRoleController.php` | 73 | تعريفات: UserRoleController؛ دوال: index, update, userModel؛ قدرات: roles.update؛ واجهات: role-permession::users.index |
| `vendor/melbedran/role-permession/stubs/routes/role-permession.php` | 24 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |

## ملفات الفرونت المعتمد

| الملف | الأسطر | المحتويات المفهرسة |
| --- | --- | --- |
| `PHASE3_IMPLEMENTATION_REPORT.md` | 234 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `PHASE4_IMPLEMENTATION_REPORT.md` | 52 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `PHASE5_IMPLEMENTATION_REPORT.md` | 73 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `PHASE6_IMPLEMENTATION_REPORT.md` | 57 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `PHASE7_IMPLEMENTATION_REPORT.md` | 53 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `PHASE8_IMPLEMENTATION_REPORT.md` | 62 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `README-ALHAMRA.md` | 76 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `README-PHASE3.md` | 47 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `README.md` | 18 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `START-HERE.html` | 4 | حقول: viewport |
| `admin/admin.css` | 7 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `admin/index.html` | 6 | حقول: viewport, theme-color |
| `admin/metrics.js` | 54 | واجهات JavaScript: AdminMetrics |
| `admin/operations.js` | 52 | حقول: ${key} |
| `admin/panda-login.css` | 269 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `admin/panda-login.js` | 84 | واجهات JavaScript: mountPandaLogin, unmountPandaLogin |
| `admin/registry.js` | 78 | واجهات JavaScript: MallAdminData, addEventListener؛ مفاتيح تخزين: nexora.phase6.mall.v1, nexora.phase6.admin-session, nexora.phase5.store. |
| `admin/reports.js` | 60 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `admin/shell.js` | 104 | مفاتيح تخزين: nexora.phase4.orders؛ حقول: ${key}, username, password |
| `assets/about-nexora-mall-art.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-beauty-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-beauty.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-electronics-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-electronics.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-fashion-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-fashion.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-food-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-food.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-home-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-home.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-kids-foreground.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/category-kids.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/how-to-shop-nexora-art.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/mall-discovery-feature.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/mall-discovery.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/mall-hero.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/mall-map/index.html` | 2320 | واجهات JavaScript: NexoraAlHamraMall؛ حقول: viewport |
| `assets/mall-statistics-atrium.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/mall_alhamra.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/nexora-3d.html` | 2312 | حقول: viewport |
| `assets/nexora-cursor.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/store-beauty.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/store-fashion.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/store-home.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/store-tech.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/weather-cloud-soft.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/weather-cloud-template.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `assets/weather-cloud.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `contact-experience/index.html` | 2706 | حقول: viewport |
| `customer/account.html` | 7 | حقول: viewport, theme-color |
| `customer/account.js` | 34 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `customer/auth-bridge.js` | 86 | واجهات JavaScript: onAuthFlip |
| `customer/auth-template.css` | 450 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `customer/auth-template.js` | 22 | واجهات JavaScript: onAuthFlip |
| `customer/auth.html` | 56 | حقول: viewport, theme-color |
| `customer/cart.html` | 7 | حقول: viewport, theme-color |
| `customer/checkout.html` | 7 | حقول: viewport, theme-color |
| `customer/customer.css` | 13 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `customer/home-count.js` | 6 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `customer/model.js` | 88 | مفاتيح تخزين: nexora.phase4., nexora.phase8.owner.v1؛ حقول: AccountRestriction |
| `customer/orders.html` | 7 | حقول: viewport, theme-color |
| `customer/orders.js` | 25 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `customer/shop.js` | 63 | حقول: method |
| `customer/success.html` | 7 | حقول: viewport, theme-color |
| `customer/tracking.html` | 7 | حقول: viewport, theme-color |
| `customer/view.js` | 26 | حقول: ${key} |
| `docs/AUTH_INTEGRATION_QA.json` | 20 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/AUTH_TEMPLATE_INTEGRATION.md` | 29 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/HOME_LINK_ADDITION.txt` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/HOME_POLISH_AFTER.txt` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/HOME_POLISH_BEFORE.txt` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/INDEX_NAVIGATION.diff` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/MERGE_REPORT.md` | 150 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/NEW_3D_MAP_INTEGRATION.md` | 21 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/OFFERS_ORIGINAL_PARALLAX_LOCAL_IMAGES.md` | 8 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ORIGINAL_SHA256.json` | 36 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_ASSETS.md` | 83 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_IMAGE_INTEGRITY_FIX.md` | 23 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_INTEGRITY.json` | 24 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_MALL_NAVIGATION.diff` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_ORIGINAL_SHA256.json` | 83 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_REDESIGN_QA_RESULTS.json` | 48 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_REDESIGN_REPORT.md` | 47 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE3_STATE_TEST_RESULTS.txt` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE5_SHA256.json` | 728 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE6_PANDA_ADMIN_LOGIN_REPORT.md` | 40 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE6_SHA256.json` | 803 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE7_FULFILLMENT_LOGIN_TEMPLATE_REPORT.md` | 26 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE7_SHA256.json` | 868 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/PHASE8_SHA256.json` | 939 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ROUND2_GLOWING_CARDS_REPORT.md` | 35 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ROUND3_TEMPLATE_MATCH_REPORT.md` | 29 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ROUND4_EXACT_ORIGINAL_TEMPLATE.md` | 27 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ROUND6_EXACT_PARALLAX_SOURCE.md` | 10 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/ROUND8_SHADOW_AND_MAP_BUTTON_FIX.md` | 7 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/UI_POLISH_REPORT.md` | 48 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/VENDOR_ANIMATED_LOGIN_INTEGRATION_REPORT.md` | 28 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/phase3-state-tests.cjs` | 29 | مفاتيح تخزين: nexora.phase3.cart.v1, nexora.phase3.favorites.v1 |
| `docs/phase4-browser.py` | 63 | مفاتيح تخزين: nexora.phase4.orders |
| `docs/phase4-orders.test.cjs` | 35 | مفاتيح تخزين: nexora.phase3.cart.v1 |
| `docs/phase5-browser.py` | 109 | مفاتيح تخزين: nexora.phase4.orders |
| `docs/phase5.test.cjs` | 45 | مفاتيح تخزين: nexora.phase4.orders, nexora.phase4.session؛ حقول: تجربة, قديم, متجر |
| `docs/phase6-browser.py` | 97 | مفاتيح تخزين: nexora.phase4.orders؛ حقول: {k}, بوابة إدارة المول, العودة للرئيسية, زبون تجريبي |
| `docs/phase6.test.cjs` | 41 | مفاتيح تخزين: nexora.phase4.orders؛ حقول: مول, قديم |
| `docs/phase7-browser.py` | 96 | مفاتيح تخزين: nexora.phase4.orders |
| `docs/phase7-view-checks.py` | 25 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `docs/phase7.test.cjs` | 63 | حقول: موظف, NotAllowedError |
| `docs/phase8-browser.py` | 92 | مفاتيح تخزين: nexora.phase4.session, nexora.phase4.orders |
| `docs/phase8-previews/overview-desktop.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/phase8-previews/overview-mobile.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `docs/phase8.test.cjs` | 44 | مفاتيح تخزين: nexora.phase4.orders, nexora.phase4.profiles |
| `docs/verify-original-files.py` | 44 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `docs/verify-phase3-preservation.py` | 28 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `fulfillment/camera.js` | 37 | واجهات JavaScript: ScannerCamera |
| `fulfillment/index.html` | 1 | حقول: viewport, theme-color |
| `fulfillment/login-bg9.jpg` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `fulfillment/login-template.css` | 158 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `fulfillment/portal.css` | 9 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `fulfillment/portal.js` | 196 | حقول: officer, credential, q, date, raw |
| `fulfillment/store.js` | 80 | واجهات JavaScript: Fulfillment؛ مفاتيح تخزين: nexora.phase4.orders, nexora.phase7.officer, nexora.phase4.checkout |
| `how-it-works.js` | 36 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `index.html` | 1021 | حقول: viewport, theme-color, Home Style, Tech Zone, Luxe Fashion, Beauty House |
| `language-switch-animation.js` | 34 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall-showcase-animation.js` | 52 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall-statistics.js` | 46 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/glowing-store-cards.css` | 238 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/glowing-template/bottle.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `mall/glowing-template/index.html` | 25 | حقول: viewport |
| `mall/glowing-template/logo.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `mall/glowing-template/style.css` | 139 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/index.html` | 173 | حقول: viewport, theme-color, description, q, sort, category, floor, status, offers |
| `mall/mall-data.js` | 91 | واجهات JavaScript: NexoraMallData |
| `mall/mall-effects.css` | 403 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/mall-effects.js` | 352 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/mall-polish.css` | 211 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/mall-polish.js` | 121 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/mall.css` | 481 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/mall.js` | 386 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/offers-original-parallax.css` | 281 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/offers-original-parallax.js` | 43 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/parallax-shoes/blue.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `mall/parallax-shoes/green.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `mall/parallax-shoes/red.png` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `mall/parallax-template-original/index.html` | 44 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/parallax-template-original/script.js` | 8 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/parallax-template-original/style.css` | 231 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `mall/product.html` | 29 | حقول: viewport, theme-color, description |
| `mall/store.html` | 29 | حقول: viewport, theme-color, description |
| `navbar-animation.js` | 106 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `nexora-cart-animation.js` | 64 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `nexora-polish.css` | 54 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `owner/NEON_LOGIN_INTEGRATION.md` | 12 | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `owner/analytics.js` | 29 | واجهات JavaScript: OwnerAnalytics |
| `owner/app.js` | 152 | حقول: NEXORA, description |
| `owner/data.js` | 82 | واجهات JavaScript: PlatformOwner؛ مفاتيح تخزين: nexora.phase8.owner.v1, nexora.phase8.owner-session, nexora.phase4.profiles |
| `owner/index.html` | 1 | حقول: viewport, theme-color |
| `owner/neon-lamp.css` | 1054 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `owner/neon-lamp.js` | 208 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `owner/neon-login.html` | 272 | حقول: viewport, theme-color, user, pin |
| `owner/owner.css` | 16 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `owner/views.js` | 69 | واجهات JavaScript: OwnerViews؛ حقول: removeLogo, showPaused, alerts |
| `script.js` | 99 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/assets/CAIRO-OFL.txt` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/bag-back.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/bag-burgundy.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/blazer-back.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/blazer-cream.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/blazer-wine.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/coat-camel.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/dress-olive.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/favicon.svg` | 1 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/assets/knit-ivory.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/loafers.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/royal-editorial.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/scarf.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/assets/skirt-satin.webp` | — | أصل بصري أو ملف توثيق أو إعداد؛ البصمة والتصنيف في سجل الجرد |
| `store-experience/css/experience-v2.css` | 514 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/css/experience.css` | 21 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/data/catalog.js` | 78 | واجهات JavaScript: NexoraCatalog |
| `store-experience/js/experience-v2.js` | 126 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/js/mall-bridge.js` | 42 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/js/motion.js` | 34 | واجهات JavaScript: NexoraMotion |
| `store-experience/js/product.js` | 10 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `store-experience/js/state.js` | 55 | واجهات JavaScript: NexoraState؛ مفاتيح تخزين: nexora.phase3.cart.v1, nexora.phase3.favorites.v1 |
| `store-experience/js/store.js` | 44 | حقول: q, sort, min, max, range, sale, favorites, available |
| `store-experience/js/ui.js` | 94 | واجهات JavaScript: NexoraUI؛ حقول: color, size, quantity |
| `styles.css` | 4024 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `thunder-text-animation.js` | 168 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/adapter.js` | 91 | واجهات JavaScript: NexoraCatalog, VendorData؛ مفاتيح تخزين: nexora.phase5.store., nexora.phase5.vendor-session |
| `vendor/analytics.js` | 64 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `vendor/animated-login.css` | 170 | حقول: password |
| `vendor/app.js` | 106 | مفاتيح تخزين: nexora.phase5.merchant, nexora.phase4.orders؛ حقول: ${name}, store, merchant, password |
| `vendor/index.html` | 4 | حقول: viewport, theme-color |
| `vendor/ledger.js` | 43 | واجهات JavaScript: VendorOrders؛ مفاتيح تخزين: nexora.phase4.orders, nexora.phase5.vendor-session, nexora.phase4.checkout |
| `vendor/manage.js` | 99 | حقول: ${name}, description |
| `vendor/qr.js` | 1256 | واجهات JavaScript: VendorQR |
| `vendor/vendor.css` | 27 | نص أو إعداد أو قالب؛ راجع الملف والخرائط التفصيلية |
| `venom-button.js` | 1864 | واجهات JavaScript: VenomButton |

## ملفات المكتبات والقوالب الجاهزة

جميع ملفات الاعتمادات الخارجية وملفات public ونواتج التشغيل موجودة بالمسار والتصنيف والحجم والبصمة في `course-inventory.json`. هذا جرد شامل للأرشيف، وليس نسبة كود المكتبات إلى الأستاذ أو ادعاء مراجعة كل سطر فيها دلاليًا.

## نتائج التحقق

الـ229 نتيجة التفصيلية في `syntax-checks.json`. نتائج اختبارات الفرونت الـ44 في `frontend-tests.txt`. تطابق ملفات الكورس المصدرية والحزمتين مع الأرشيف في `course-source-integrity.json`.
