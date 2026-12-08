# تقرير التدقيق الشامل — Laravel TaskDock

**تاريخ التدقيق:** 2026-12-07  
**النطاق:** مراجعة ساكنة للشيفرة، مع توثيق نتيجة تشغيل الاختبارات الواردة أدناه. لم تُعد الاختبارات أو يُتصل بقاعدة البيانات أثناء تحديث التقرير.
**المهارات المستخدمة:** `security-audit`، `performance-audit`، `database-optimization`، `architecture-review`، `testing-qa`.

## الملخص التنفيذي

أظهر التدقيق الأولي مشكلة حرجة في التسجيل العام: كان التسجيل ينشئ مستخدمًا دون تحديد دور، بينما يعرّف ترحيل المستخدمين الدور الافتراضي `admin`. كما رُصدت مشكلات تعديل المشاريع ولوحة التحكم ونطاق ملكية الموارد. عولجت A-01 وA-02 وA-03 وA-05 لاحقًا وفق تحديثات هذا التقرير؛ انخفضت استعلامات قوائم المهام بعد eager loading. ما زالت نتائج أخرى مثل A-06 وA-07 ونقص تغطية بعض الوظائف بحاجة إلى معالجة أو تحقق. ونجاح الاختبارات لا يغطي تلقائيًا الوظائف غير الممثلة فيها.

**الأعداد حسب الخطورة:** Critical: 1، High: 1، Medium: 7، Low: 4.  
**التصنيف:** 10 نتائج مؤكدة من الشيفرة، و3 نتائج محتملة تعتمد على سياسة عزل المسؤولين أو محرك/بيانات التشغيل. لم يُثبت وجود استغلال أو يُنفذ اختبار حي.

## النتائج مرتبة حسب الأولوية

### A-01 — التسجيل العام ينشئ حسابات بصلاحية مسؤول

- **الخطورة:** Critical
- **التصنيف:** مؤكدة
- **الموقع:** [routes/auth.php](../routes/auth.php#L18)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L33)، [2014_10_12_000000_create_users_table.php](../database/migrations/2014_10_12_000000_create_users_table.php#L20)، [AdminMiddleware.php](../app/Http/Middleware/AdminMiddleware.php#L18)
- **الوصف والدليل:** مسار التسجيل ضمن مجموعة `guest` ومتاح لغير المسجلين. يتحقق `RegisteredUserController::store` من الاسم والبريد وكلمة المرور، ثم ينشئ المستخدم دون تمرير `role`. يحدد مخطط `users.role` القيمة الافتراضية `admin`، ويمنح `AdminMiddleware` صلاحية الوصول بمجرد تطابق الدور مع `admin`.
- **الأثر:** يمكن لأي زائر يسجل حسابًا جديدًا الحصول على صلاحيات المسؤول، بما فيها الوظائف المحمية بوسيط `admin`.
- **الإصلاح المقترح:** اجعل التسجيل العام ينشئ دورًا محدودًا بصورة صريحة ومضمونة على الخادم، ولا تعتمد على قيمة افتراضية إدارية في المخطط. اختبر أن التسجيل لا يمنح الدور الإداري، مع إبقاء إنشاء المسؤولين ضمن مسار موثوق ومصرّح به.

### A-02 — تعديل المشاريع لا يتطلب تسجيل الدخول أو صلاحية مناسبة

- **الخطورة:** High
- **التصنيف:** مؤكدة
- **الموقع:** [web.php](../routes/web.php#L44)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L64)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L73)
- **الوصف والدليل:** مسارا `projects.edit` و`projects.update` لا يعرّفان `auth` أو `admin`، بخلاف مسارات إنشاء المشروع وحذفه في الملف نفسه. يأخذ المتحكم المشروع بواسطة model binding ويحدّثه دون فحص مالكه أو تفويض على المورد. كما يعيّن `user_id` إلى `auth()->id()` أثناء التحديث.
- **الأثر:** يستطيع مستخدم مسجل عادي تعديل مشروع لا يملكه، وقد ينقل ملكيته إليه. كما أن صفحة التعديل نفسها لا تتطلب مصادقة، ما قد يكشف بيانات المشروع.
- **الإصلاح المقترح:** فرض المصادقة والتفويض على مساري العرض والتحديث، وربط التحقق بمالك المشروع أو سياسة وصول واضحة. لا تغيّر المالك ضمن تحديث بيانات المشروع إلا في عملية نقل ملكية مصرح بها.

### A-03 — تعريف مكرر لمسار لوحة التحكم (تم الإصلاح)

- **الخطورة:** Medium
- **الحالة:** Resolved.
- **الموقع:** [web.php](../routes/web.php#L26)، [DashboardController.php](../app/Http/Controllers/DashboardController.php#L15)، [User.php](../app/Models/User.php#L11)، [DashboardAuthorizationTest.php](../tests/Feature/DashboardAuthorizationTest.php#L12).
- **الوصف والدليل:** كان `GET /dashboard` معرّفًا مرتين، ما سمح للتعريف الأخير بإزالة حماية المسار. أزيل التكرار وأصبح التعريف الوحيد يربط `DashboardController@index` بوسيط `auth`. لا يطبق `User` واجهة `MustVerifyEmail`، لذلك لم يُضف وسيط `verified`.
- **الأثر الحالي:** اختُبر أن الزائر يُحوّل إلى صفحة الدخول، وأن المستخدم المسجل غير موثق يستطيع فتح لوحة التحكم.
- **التحقق الفعلي:** الاختبارات المركزة نجحت: 3 tests، 4 assertions. المجموعة الكاملة نجحت: 33 tests، 84 assertions، 0 failures. وأظهر `php artisan route:list --path=dashboard -v` تعريفًا واحدًا مع `DashboardController@index` ووسيطَي `web` و`Authenticate`.

### A-04 — عمليات المسؤول لا تقيّد الموارد بمالكها أو نطاقه

- **الخطورة:** Medium
- **التصنيف:** محتملة — تتوقف على ما إذا كان لكل مسؤول نطاق بيانات مستقل
- **الموقع:** [TaskController.php](../app/Http/Controllers/TaskController.php#L54)، [TaskController.php](../app/Http/Controllers/TaskController.php#L103)، [ProjectUserController.php](../app/Http/Controllers/ProjectUserController.php#L31)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L79)، [web.php](../routes/web.php#L49)
- **الوصف والدليل:** يتحقق إنشاء/تعديل المهام من وجود `project_id` و`assigned_to` عالميًا فقط، كما يتحقق إسناد أعضاء المشروع من وجود المستخدم فقط. وتُمرّر مسارات تعديل/حذف المستخدمين إلى model binding دون فحص `created_by`. في المقابل، الواجهات والعلاقات تعرض موارد المسؤول الحالي التي أنشأها، ما يوحي بوجود نطاق ملكية.
- **الأثر:** إذا كان المقصود عزل بيانات كل مسؤول، يستطيع مسؤول مصادق عليه إرسال معرّفات موارد لمسؤول آخر لتغيير المهمة أو إسناد مستخدم/عضو خارج نطاقه. لم يُحسم من الشيفرة وحدها إن كان المسؤولون مقصودًا أن يكونوا عالميي الصلاحية.
- **الإصلاح المقترح:** حسم سياسة تعدد المسؤولين أولًا. إن كان العزل مطلوبًا، استخدم سياسات تفويض واستعلامات مرتبطة بالمستخدم الحالي، وقواعد تحقق تربط المهمة بالمشروع والمستخدم المصرح بهما بدل `exists` العام.

### A-05 — استعلامات N+1 عند عرض المهام (تم الحل)

- **الخطورة:** Medium
- **الحالة:** Resolved.
- **الموقع:** [TaskController.php](../app/Http/Controllers/TaskController.php#L18)، [TaskController.php](../app/Http/Controllers/TaskController.php#L25)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L64)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L67)، [tasks/mytasks.blade.php](../resources/views/tasks/mytasks.blade.php#L63)، [Task.php](../app/Models/Task.php#L14)، [TaskListEagerLoadingTest.php](../tests/Feature/TaskListEagerLoadingTest.php#L18).
- **السبب السابق:** كانت القائمتان تحمّلان مجموعة المهام فقط؛ ثم يصل قالب المسؤول داخل الحلقة إلى `project` و`assignee` لكل مهمة، ويصل قالب My Tasks إلى `project` لكل مهمة.
- **الإصلاح:** تستخدم قائمة المسؤول `allTasksCreated()->with(['project', 'assignee'])->get()`، وتستخدم My Tasks `assignedTasks()->with('project')->get()`. ظل نطاق كل قائمة وبياناتها كما كانا.
- **القياس الفعلي:** باستخدام `DB::listen` وعدّ استعلامات `SELECT` أثناء طلب القائمة، على SQLite `:memory:` وثلاث مهام اختبارية ومشروع ومكلّف اصطناعيين:

  | القائمة | قبل الإصلاح | بعد الإصلاح |
  |---|---:|---:|
  | Admin task list | 7 | 3 |
  | My Tasks list | 4 | 2 |

- **الاختبارات:** `TaskListEagerLoadingTest.php`: اختباران و13 assertion. آخر تشغيل كامل: 35 tests، 97 assertions، 0 failures.
- **حدود القياس:** هذه أعداد `SELECT` فقط في اختبارات SQLite in-memory؛ لم يُقَس زمن الاستجابة ولم تُستخدم قاعدة إنتاج.

### A-06 — استعلامات N+1 في صفحة إدارة المستخدمين

- **الخطورة:** Medium
- **التصنيف:** مؤكدة
- **الموقع:** [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L20)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L23)، [User.php](../app/Models/User.php#L52)
- **الوصف والدليل:** يجلب المتحكم مجموعة `createdUsers` ثم يقرأ `teamProjects` لكل مستخدم داخل حلقة لحساب المستخدمين ذوي المشاريع. الوصول إلى علاقة Eloquent غير المحملة داخل الحلقة يصدر استعلامًا منفصلًا لكل مستخدم.
- **الأثر:** يتزايد عدد الاستعلامات خطيًا مع عدد المستخدمين المنشئين.
- **الإصلاح المقترح:** حمّل علاقة `teamProjects` مسبقًا أو احسب الإحصاءات باستعلام مجمّع في قاعدة البيانات، مع اختبار يحصر عدد الاستعلامات عند زيادة عدد المستخدمين.

### A-07 — تحميل مجموعات كاملة ومعالجة بعض الإحصاءات في الذاكرة

- **الخطورة:** Medium
- **التصنيف:** مؤكدة
- **الموقع:** [TaskController.php](../app/Http/Controllers/TaskController.php#L18)، [TaskController.php](../app/Http/Controllers/TaskController.php#L23)، [TaskController.php](../app/Http/Controllers/TaskController.php#L24)، [index.blade.php](../resources/views/tasks/index.blade.php#L60)، [mytasks.blade.php](../resources/views/tasks/mytasks.blade.php#L59)
- **الوصف والدليل:** تُقرأ علاقات المهام كمجموعات كاملة دون ترقيم صفحات. وفي `myTasks` تُحسب المهام المتأخرة والقادمة باستعمال مرشحات Collection بعد تحميل المهام، بدل تصفية النتائج وتجميعها في قاعدة البيانات. تعرض القوالب كل العناصر في حلقة.
- **الأثر:** يزداد استهلاك الذاكرة وحجم الاستجابة وزمن العرض مع نمو عدد المهام، حتى عندما تكون الحاجة إلى الإحصاء فقط.
- **الإصلاح المقترح:** استخدام ترقيم صفحات لقوائم المهام، وتحويل العدّ والتصفية إلى استعلامات قاعدة بيانات مناسبة، مع جلب الأعمدة والعلاقات اللازمة فقط.

### A-08 — التراجع عن ترحيل `created_by` لا يزيل التغيير

- **الخطورة:** Medium
- **التصنيف:** مؤكدة
- **الموقع:** [2026_08_18_010315_add_created_by_to_tasks_table.php](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php#L26)
- **الوصف والدليل:** يضيف `up()` العمود والمفتاح الأجنبي `created_by` إلى `tasks`، بينما يحتوي `down()` على إغلاق `Schema::table` فارغ ولا يحذف العمود أو القيد.
- **الأثر:** لا يعيد rollback المخطط إلى الحالة السابقة، وقد يعرقل التراجع أو إعادة تطبيق الترحيل في بيئات النشر.
- **الإصلاح المقترح:** عكس التغيير في `down()` مع مراعاة حذف المفتاح الأجنبي والعمود بترتيب متوافق مع محركات قاعدة البيانات المستخدمة.

### A-09 — حقل الدور غير خاضع للتحقق في إنشاء وتحديث المستخدم

- **الخطورة:** Low
- **التصنيف:** مؤكدة
- **الموقع:** [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L48)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L57)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L88)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L96)
- **الوصف والدليل:** قواعد التحقق في عمليتي الإنشاء والتحديث لا تتضمن `role`، لكن المتحكم يمرر `$request->role` إلى التخزين. اختيار الدور في Blade لا يغني عن تحقق الخادم، والمخطط يقيد القيمة بقيم enum.
- **الأثر:** يمكن للطلب غير الصحيح أو الناقص أن يصل إلى قاعدة البيانات وينتهي بخطأ تخزين بدل استجابة تحقق واضحة. لا يثبت ذلك تصعيدًا من مستخدم عادي، لأن المسارات محمية بوسيط المسؤول وقيم المخطط محدودة.
- **الإصلاح المقترح:** أضف تحققًا خادميًا صريحًا من أن الدور مطلوب ومن مجموعة الأدوار المسموح بها، واستخدم البيانات المتحقق منها فقط.

### A-10 — تكرار إسناد عضو قد يصطدم بالمفتاح الأساسي للجدول الوسيط

- **الخطورة:** Low
- **التصنيف:** مؤكدة
- **الموقع:** [ProjectUserController.php](../app/Http/Controllers/ProjectUserController.php#L34)، [ProjectUserController.php](../app/Http/Controllers/ProjectUserController.php#L39)، [2026_08_10_231120_create_project_user_table.php](../database/migrations/2026_08_10_231120_create_project_user_table.php#L18)
- **الوصف والدليل:** يتحقق الطلب من أن `users` مصفوفة وأن كل معرّف موجود، ثم يستعمل `attach`. لا توجد قاعدة `distinct` ولا تحقق من أن العضو غير مرتبط بالفعل. يفرض الجدول مفتاحًا أساسيًا مركبًا على `(user_id, project_id)`.
- **الأثر:** إعادة إرسال عضو مرتبط مسبقًا أو إرسال المعرّف نفسه مرتين قد ينتج تعارض مفتاح أساسي وخطأ طلب.
- **الإصلاح المقترح:** ارفض العناصر المكررة والمرتبطة مسبقًا بتحقق واضح، أو استخدم عملية ربط idempotent مع معالجة متوافقة مع سلوك المشروع.

### A-11 — فهارس علاقات البحث تعتمد على محرك قاعدة البيانات

- **الخطورة:** Low
- **التصنيف:** محتملة — يلزم تأكيد محرك قاعدة البيانات وخطط الاستعلام
- **الموقع:** [2026_08_10_231120_create_project_user_table.php](../database/migrations/2026_08_10_231120_create_project_user_table.php#L15)، [2026_08_10_231120_create_project_user_table.php](../database/migrations/2026_08_10_231120_create_project_user_table.php#L18)، [config/database.php](../config/database.php#L66)
- **الوصف والدليل:** المفتاح المركب لجدول `project_user` يبدأ بـ`user_id`، بينما علاقة أعضاء المشروع تبحث عبر `project_id`. لا يعرّف الترحيل فهرسًا صريحًا يبدأ بـ`project_id`. ويدعم الإعداد PostgreSQL، الذي لا ينشئ تلقائيًا فهرسًا على أعمدة الجهة المرجِعة للمفتاح الأجنبي. لا يُعرف محرك التشغيل الفعلي، وقد تنشأ فهارس ضمنية في محركات أخرى.
- **الأثر:** قد تصبح استعلامات أعضاء المشروع أو استعلامات المهام حسب مفاتيح العلاقات أبطأ مع نمو البيانات على محركات لا توفر فهرسة ضمنية مناسبة.
- **الإصلاح المقترح:** بعد تحديد المحرك وقياس خطط الاستعلام الفعلية، أضف الفهارس الضرورية فقط، مع فحص فهارس أعمدة `project_id` و`assigned_to` و`created_by` في الاستخدامات الفعلية.

### A-12 — لا توجد اختبارات وظائف لتدفقات المشاريع والمهام والمسؤول

- **الخطورة:** Low
- **التصنيف:** مؤكدة
- **الموقع:** [tests/Feature/Auth/RegistrationTest.php](../tests/Feature/Auth/RegistrationTest.php#L20)، [tests/Feature/ProfileTest.php](../tests/Feature/ProfileTest.php#L13)، [tests/Unit/ExampleTest.php](../tests/Unit/ExampleTest.php#L12)، `tests/Feature/` — لا توجد ملفات اختبار لمشاريع أو مهام أو إدارة المستخدمين.
- **الوصف والدليل:** مجموعة الاختبارات الموجودة تغطي تسجيل الدخول والتسجيل وإعادة تعيين كلمة المرور والتحقق من البريد والملف الشخصي، إضافة إلى اختبارات أمثلة. لا توجد اختبارات Feature تغطي CRUD المشاريع والمهام، إسناد المستخدمين، حدود صلاحيات المسؤول، أو ملكية الموارد. اختبار التسجيل الحالي يتحقق من المصادقة وإعادة التوجيه، لا من دور الحساب الناتج.
- **نتيجة التشغيل:** نجحت الاختبارات الموجودة جميعها في التشغيل المسجل أدناه. هذه النتيجة لا تعني أن الوظائف غير المغطاة قد اختُبرت.
- **الأثر:** يمكن أن تمر أخطاء الصلاحيات والملكية والتحقق والربط دون كشفها آليًا. هذا نقص تغطية، وليس دليلًا بحد ذاته على فشل سلوك آخر.
- **الإصلاح المقترح:** أضف اختبارات Feature معزولة لهذه المسارات، تشمل الزائر والمستخدم العادي والمسؤول، ومحاولات الوصول لمورد خارج النطاق، والقيم غير الصالحة والحالات الحدية.

### A-13 — حذف حساب مالك قد يحذف مشاريعه ومهامها تبعًا

- **الخطورة:** Medium
- **التصنيف:** محتملة — تعتمد على سياسة الاحتفاظ المقصودة
- **الموقع:** [ProfileController.php](../app/Http/Controllers/ProfileController.php#L53)، [2026_08_10_225044_create_projects_table.php](../database/migrations/2026_08_10_225044_create_projects_table.php#L16)، [2026_08_10_234420_create_tasks_table.php](../database/migrations/2026_08_10_234420_create_tasks_table.php#L16)
- **الوصف والدليل:** يتيح مسار الملف الشخصي للمستخدم حذف حسابه بعد التحقق من كلمة المرور. يحدد المخطط حذف المشاريع عند حذف مالكها، وحذف المهام عند حذف المشروع. لا توضح الملفات سياسة الاحتفاظ المطلوبة لبيانات المشاريع عند حذف حساب مسؤول.
- **الأثر:** حذف حساب مسؤول يزيل مشاريعه، وما يتبعها من مهام وروابط أعضاء، بصورة متسلسلة.
- **الإصلاح المقترح:** وثّق قرار الاحتفاظ بالبيانات. إذا كان حذف المشاريع غير مقصود، فاعتمد أرشفة أو نقل ملكية أو إجراء حذف مضبوطًا بدل الاعتماد على cascade وحده.

## Validation — التحقق والتفكير النقدي

### نتيجة الاختبارات السابقة

وفق نتيجة التنفيذ المقدمة سابقًا، تم تثبيت حزم npm، ثم نجح `npm run build` وأنشأ `public/build/manifest.json`. تلت ذلك نتيجة الاختبارات التالية، وهي محفوظة كما وردت:

- **الاختبارات:** 25 tests passed
- **Assertions:** 61
- **Failures:** 0
- **المدة:** 2.71 ثانية

هذه النتيجة التاريخية تثبت نجاح الاختبارات الموجودة وقتها فقط، ولم تكن تغطي A-01 أو A-02 أو A-03 أو A-05 أو A-06. لاحقًا أضيف اختبار قياس لـA-05 وسُجلت مقارنة عدد استعلامات SELECT أدناه؛ أما A-06 فما زالت دون قياس مخصص.

### ترتيب التحقق والأولوية

| الترتيب | النتيجة | الأولوية | الحالة | سبب الأولوية |
|---:|---|---|---|---|
| 1 | A-01 — دور المسؤول عند التسجيل العام | Critical | Confirmed من الشيفرة؛ لم يُختبر عمليًا | مسار عام يمرر إنشاء المستخدم إلى قيمة مخطط افتراضية تمنح صلاحيات إدارية. |
| 2 | A-02 — تعديل المشاريع بلا مصادقة/تفويض | High | Confirmed من الشيفرة؛ لم يُختبر عمليًا | مساران للتعديل بلا وسيط حماية، والمتحكم لا يفحص الملكية. |
| 3 | A-03 — تعريف لوحة التحكم المكرر | Medium | Confirmed بتحليل تسجيل المسارات؛ لم يُرسل طلب محلي | التعريف الأخير يستبدل المسار المحمي ويزيل قيد `verified`. |
| 4 | A-05 — N+1 في قوائم المهام | Medium | Resolved؛ SELECT انخفض من 7 إلى 3 ومن 4 إلى 2 | حُمّلت العلاقات المستخدمة مسبقًا، وأُثبتت المقارنة باختبار على SQLite in-memory. |
| 5 | A-06 — N+1 في قائمة المستخدمين | Medium | Confirmed كنمط شيفرة؛ لم يُقَس عدد SQL عمليًا | تحميل `teamProjects` داخل حلقة قد يصدر استعلامًا لكل مستخدم. |

### أدلة التحقق لكل نتيجة

#### A-01 — التسجيل العام ينشئ حسابًا بدور مسؤول

- **الملفات والأسطر:** [routes/auth.php](../routes/auth.php#L18)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L33)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L39)، [2014_10_12_000000_create_users_table.php](../database/migrations/2014_10_12_000000_create_users_table.php#L20)، [AdminMiddleware.php](../app/Http/Middleware/AdminMiddleware.php#L18).
- **السبب الفعلي:** `POST /register` داخل مجموعة `guest`. قواعد التحقق لا تتضمن `role`، وبيانات `User::create` لا تمررها؛ بينما ترحيل `users` يجعل الدور الافتراضي `admin`، ويعتمد وسيط المسؤول على هذا الدور.
- **الدليل والحالة:** السلسلة بين المسار والمتحكم والمخطط والوسيط مؤكدة من الشيفرة. التصنيف **Confirmed على مستوى الشيفرة**، وليس نتيجة طلب تسجيل أُرسل محليًا. لا يمكن تأكيد أن مخطط قاعدة البيانات المحلية يطابق آخر ترحيل دون فحص غير مسموح به هنا.
- **الأثر:** إذا كان المخطط المحلي مطبقًا كما هو، يحصل التسجيل العام على صلاحيات المسؤول.
- **تحقق إضافي مقترح:** في بيئة محلية معزولة وقاعدة بيانات مؤقتة جديدة فقط، اختبر ناتج التسجيل وتأكد من الدور المعيّن فعليًا. لا تستخدم قاعدة الإنتاج ولا بيانات مستخدمين قائمة.

#### A-02 — مسارا تعديل المشروع بلا مصادقة أو تفويض على المورد

- **الملفات والأسطر:** [web.php](../routes/web.php#L44)، [web.php](../routes/web.php#L46)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L64)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L73)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L81).
- **السبب الفعلي:** مسارا العرض والتحديث لا يعلنان `auth` أو `admin`. `edit` يعرض المشروع المعطى، و`update` يتحقق من حقول المحتوى فقط ثم يحدّث المشروع دون policy أو فحص ملكية، ويعيّن `user_id` إلى المستخدم الحالي.
- **الدليل والحالة:** غياب الوسيط وفحص الملكية ظاهر في تعريف المسارات والمتحكم؛ التصنيف **Confirmed على مستوى الشيفرة**. لم يُرسل طلب HTTP أو ينفذ تحديث فعلي، لأن ذلك يحتاج سجل مشروع وطلبًا قد يغير بياناته.
- **الأثر:** يستطيع مستخدم مسجل تعديل مشروع خارج ملكيته ونقل المالك إلى حسابه؛ كما يمكن فتح صفحة التعديل دون مصادقة.
- **تحقق إضافي مقترح:** اختبر في قاعدة اختبار مؤقتة مشروعًا مملوكًا لحساب آخر، مع طلبات زائر ومستخدم عادي ومسؤول. تحقق من منع الوصول دون لمس قاعدة قائمة.

#### A-03 — تكرار مسار لوحة التحكم يبدل المسار المحمي

- **الملفات والأسطر:** [web.php](../routes/web.php#L26)، [web.php](../routes/web.php#L38)، [RouteCollection.php](../vendor/laravel/framework/src/Illuminate/Routing/RouteCollection.php#L65).
- **السبب الفعلي:** يسجل `web.php` المسار `GET /dashboard` أولًا مع `auth` و`verified`، ثم يسجله ثانية لمتحكم دون هذين الوسيطين. تحتفظ مجموعة المسارات في Laravel بتعريف لكل طريقة ومسار، ويكتب التعريف اللاحق فوق السابق.
- **الدليل والحالة:** مقارنة التعريفين مع تخزين المسار في Laravel تثبت تعارض التسجيل؛ التصنيف **Confirmed بتحليل الشيفرة وإطار العمل**. لم يُنفذ `route:list` أو طلب HTTP محلي، لذلك لم يتم التحقق من خريطة المسارات وقت التشغيل.
- **الأثر:** لا يُطبق قيد `verified` على التعريف الفعلي وفق آلية التخزين المذكورة. لا أعتبر ذلك إثباتًا لقراءة بيانات فعلية أو لاجتياز طلب حي.
- **تحقق إضافي مقترح:** في نسخة محلية، افحص middleware للمسار الناتج أو أضف اختبارًا معزولًا يطلب لوحة التحكم بحساب غير موثق؛ لا تستخدم بيانات إنتاج.

#### A-05 — N+1 في قوائم المهام (تم الحل والتحقق)

- **الحالة والخطورة:** Resolved — Medium.
- **الملفات والأسطر:** [TaskController.php](../app/Http/Controllers/TaskController.php#L18)، [TaskController.php](../app/Http/Controllers/TaskController.php#L25)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L64)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L67)، [tasks/mytasks.blade.php](../resources/views/tasks/mytasks.blade.php#L63)، [Task.php](../app/Models/Task.php#L14)، [Task.php](../app/Models/Task.php#L18)، [User.php](../app/Models/User.php#L56)، [User.php](../app/Models/User.php#L64)، [TaskListEagerLoadingTest.php](../tests/Feature/TaskListEagerLoadingTest.php#L18).
- **العلاقات التي كانت تُحمّل كسولًا:** `Task::project` في قائمتي المسؤول وMy Tasks، و`Task::assignee` في قائمة المسؤول. تظهر قراءتها داخل حلقات العرض في `tasks/index.blade.php` و`tasks/mytasks.blade.php`.
- **التغيير:** يستخدم `TaskController@index` eager loading لـ`project` و`assignee`، بينما يحمل `myTasks` علاقة `project` فقط لأنها العلاقة المستخدمة في ذلك العرض.
- **طريقة القياس ونتيجته:** سُجلت استعلامات `SELECT` عبر `DB::listen` أثناء طلب كل صفحة، مع ثلاث مهام ومشروع ومكلّف اصطناعيين، باستخدام إعداد PHPUnit وSQLite `:memory:`. Admin task list: **7 قبل / 3 بعد**. My Tasks list: **4 قبل / 2 بعد**. استخدمت الاختبارات البيانات والظروف نفسيهما للمقارنة، ولم يُقَس زمن الاستجابة.
- **الاختبارات الفعلية:** `TaskListEagerLoadingTest.php`: اختباران و13 assertion؛ تتحقق أيضًا من أن العلاقات المطلوبة محمّلة. آخر تشغيل كامل لـPHPUnit: **35 tests، 97 assertions، 0 failures**.
- **حدود التحقق:** النتائج تخص استعلامات `SELECT` في قاعدة اختبار مؤقتة، ولا تمثل قياسًا على قاعدة إنتاج أو استنتاجًا عن زمن الاستجابة.

#### A-06 — N+1 في إحصاء ارتباط المستخدمين بالمشاريع

- **الملفات والأسطر:** [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L20)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L23)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L24)، [User.php](../app/Models/User.php#L52).
- **السبب الفعلي:** يجلب المتحكم قائمة المستخدمين المنشئين، ثم يقرأ `$user->teamProjects` لكل مستخدم داخل حلقة لحساب الإحصاءات. العلاقة معرفة بـ`belongsToMany` ولا تظهر محملة مسبقًا في هذا المسار.
- **الدليل والحالة:** تركيب الحلقة والوصول إلى العلاقة يثبت **نمط N+1 في الشيفرة**، لا عدد الاستعلامات المنفذ فعليًا. لم يُجر قياس SQL أو استعلامات محلية.
- **الأثر:** قد يزيد عدد الاستعلامات خطيًا مع عدد المستخدمين ويبطئ صفحة الإدارة.
- **تحقق إضافي مقترح:** استخدم قاعدة مؤقتة وبيانات اصطناعية، وسجل الاستعلامات أثناء طلب الصفحة مع أعداد مستخدمين مختلفة. لا تغيّر بيانات قائمة.

### حدود هذا التحقق

- لم أنفذ طلبات HTTP أو اختبارات إضافية لهذه النتائج؛ تجنبًا لاستخدام قاعدة بيانات غير معزولة أو تغيير بيانات، ولعدم افتراض أن بيئة الاختبار المحلية منفصلة عن الإنتاج.
- كلمة **Confirmed** في الجدول تعني أن سبب النتيجة ظاهر ومثبت من مصدر المشروع أو آلية Laravel؛ ولا تعني أن استغلالًا أو أداءً مقاسًا قد ثبت عمليًا.
- الاختبارات السابقة (25 tests passed، 61 assertions، 0 failures، 2.71 ثانية) محفوظة كما هي، لكنها لا تغطي السلوكيات المحددة أعلاه.

## نتائج راجعتها ولم أعدّها ثغرات مؤكدة

- **CORS wildcard — False Positive ضمن الأدلة المتاحة:** يسمح [cors.php](../config/cors.php#L22) بأي origin لمسارات API، لكن `supports_credentials` معطل، والمسار الوحيد الظاهر في [api.php](../routes/api.php#L17) محمي بـ`auth:sanctum`. لم يظهر من الشيفرة المتاحة مسار API حساس غير محمي يثبت أثرًا عمليًا. يلزم إعادة التقييم إذا أضيفت واجهات أو تغيّر أسلوب المصادقة.
- مخرجات Blade المستخدمة في القوالب التشغيلية التي تمت مراجعتها تستخدم `{{ ... }}` المهربة. لم أعتبر النصوص المعروضة منها دليلًا على XSS.

## القيود وما لم يمكن التحقق منه

- نتيجة الاختبارات أعلاه هي نتيجة التنفيذ المقدمة؛ لم أعد تشغيل PHPUnit أو أوامر Artisan عند تحديث التقرير. لم أتحقق بشكل مستقل من قاعدة البيانات التي استخدمها ذلك التشغيل، لذا لا أستنتج منه استخدام قاعدة معزولة.
- لم يُقرأ ملف `.env` لتجنب كشف أسرار أو قيم تشغيل فعلية. لذلك لم يمكن تأكيد محرك قاعدة البيانات الفعلي، إعداد `APP_DEBUG` الفعلي، إعدادات الكوكيز، أو إعدادات الخدمات الخارجية.
- لم تُختبر النتائج الأمنية أو الأداء عبر طلبات HTTP أو قياس SQL أو خطط تنفيذ؛ فنجاح مجموعة الاختبارات لا يغطي هذه المسارات غير الموجودة ضمن الاختبارات. يلزم تحقق منفصل في بيئة اختبار معزولة قبل اعتماد أي إصلاح أو تغيير مخطط.
- نتائج عزل بيانات المسؤولين، وفهارس قاعدة البيانات، وحذف بيانات مالك الحساب تعتمد على قرارات المنتج ومحرك/بيانات التشغيل، وقد صُنفت «محتملة» بدل الجزم بها.

**حالة التدقيق:** اكتمل التدقيق الساكن. لم تُجرَ أي إصلاحات أو تعديلات على ملفات التطبيق أو قاعدة البيانات.

## Installed Skills Re-Audit – December 2026

> هذا ملحق لإعادة التدقيق على حالة المستودع الحالية، ويحدّث أحكام A-01 إلى A-13 الواردة أعلاه. تبقى نتائج التدقيق التاريخية ونتائج الاختبارات السابقة محفوظة كما سُجلت؛ عند التعارض، تعكس حالات هذا الملحق الشيفرة الحالية.

### المهارات ومصادرها

| المهارة المقروءة والمطبقة | المصدر العام المثبت في `skills-lock.json` |
|---|---|
| `laravel-owasp-security` | [AsyrafHussin/agent-skills](https://github.com/AsyrafHussin/agent-skills/tree/ae1c999dcd7415d03ca42e49b068c2353ff4dc57/skills/laravel-owasp-security) |
| `performance-audit` | [plannotator/performance-audit](https://github.com/plannotator/performance-audit/tree/f434d5da635e43aae84f62ed4eb5eb885a498325) |
| `laravel-database-optimization` | [AsyrafHussin/agent-skills](https://github.com/AsyrafHussin/agent-skills/tree/ae1c999dcd7415d03ca42e49b068c2353ff4dc57/skills/laravel-database-optimization) |
| `laravel-patterns` | [hadyfayed/laravel-agent](https://github.com/hadyfayed/laravel-agent/tree/a41cb756735381d6293fed5523d8140bb287a9b3/skills/laravel-patterns) |
| `laravel-testing` | [AsyrafHussin/agent-skills](https://github.com/AsyrafHussin/agent-skills/tree/ae1c999dcd7415d03ca42e49b068c2353ff4dc57/skills/laravel-testing) |

قُرئت ملفات `SKILL.md` وملفات القواعد ذات الصلة قبل تطبيقها. المشروع يستخدم Laravel 10.50.2 وPHPUnit 10.5.64، وبيئة التنفيذ التي أظهرتها PHPUnit هي PHP 8.3.0. المهارات التي توثق Laravel 13 استُخدمت كمبادئ تدقيق عامة فقط؛ لم تُنقل منها APIs أو افتراضات خاصة بإصدارات أحدث. واجهة المشروع المقروءة مبنية على Blade، ولم يظهر اعتماد React/Inertia في manifest المقروء.

### النطاق وطريقة التحقق

راجعت المسارات، وحدات التحكم، النماذج والعلاقات، middleware، migrations، قوالب Blade، الاختبارات وإعدادات Laravel ذات الصلة. شمل فحص الأمان التسجيل وتسجيل الدخول والتحقق من البريد وCSRF والتحقق من المدخلات والصلاحيات وملكية الموارد. وشمل فحص الأداء تحميل العلاقات والقوائم، وفحص قاعدة البيانات العلاقات والفهارس والتراجع عن migrations، وفحص البنية توزيع المسؤوليات وتغطية الاختبارات.

- شُغّل `.\vendor\bin\phpunit.bat --do-not-cache-result` باستخدام إعداد `phpunit.xml` الذي يضبط `DB_CONNECTION=sqlite` و`DB_DATABASE=:memory:`.
- شُغّل `php artisan route:list --path=dashboard -v` محليًا، مع تمرير إعداد SQLite in-memory للعملية.
- لم تُنفّذ migrations يدويًا، ولم تُرسل طلبات إلى قاعدة بيانات أو خادم خارجي، ولم تُنفذ اختبارات حمل أو تغييرات بيانات.
- قياس A-05 أدناه هو لأعداد استعلامات `SELECT` في SQLite in-memory فقط، وليس لأزمنة الاستجابة. لم يُجر قياس SQL مخصص لـA-06.

### إعادة تصنيف النتائج A-01 إلى A-13

| النتيجة | الحالة الحالية | سبب الحكم الحالي |
|---|---|---|
| A-01 | **Resolved** | التسجيل يمرر `role=user` صراحةً، والقيمة الافتراضية في migration أصبحت `user`، واختبار التسجيل يفحص الدور. |
| A-02 | **Resolved** | مسارا التعديل محميان بـ`auth,admin`، و`edit/update` يفحصان مالك المشروع، والتحديث لا يعيّن `user_id`. توجد اختبارات Feature تغطي ذلك. |
| A-03 | **Resolved** | أزيل تعريف المسار المكرر وأُضيف `auth`؛ اختُبر تحويل الزائر ووصول المستخدم، وأظهر `route:list` middleware `Authenticate`. |
| A-04 | **Needs Validation** | توجد عمليات إدارية بربط موارد غير مقيّد بالمالك، لكن مدى عزل بيانات كل Admin يحتاج حسم سياسة المنتج. |
| A-05 | **Resolved** | انخفضت استعلامات `SELECT` لقائمة المسؤول من 7 إلى 3، ولقائمة My Tasks من 4 إلى 2 باستخدام eager loading؛ القياس على SQLite in-memory وبيانات اختبار. |
| A-06 | **Confirmed (نمط شيفرة)** | قراءة `teamProjects` داخل حلقة المستخدمين دون eager loading؛ لم يُقَس عدد الاستعلامات فعليًا. |
| A-07 | **Hardening** | القوائم والإحصاءات تُحمّل كمجموعات كاملة وتُعالج جزئيًا في الذاكرة؛ الأثر يتوقف على حجم البيانات. |
| A-08 | **Confirmed** | `down()` في migration إضافة `created_by` لا يزيل العمود أو القيد. |
| A-09 | **Hardening** | `role` يُمرر للتخزين دون قاعدة تحقق، مع أن المسارات إدارية والمخطط يقيّد القيم. |
| A-10 | **Hardening** | `attach` قد يعيد إدخال عضو مكرر أو مرتبط مسبقًا، بينما pivot يفرض مفتاحًا أساسيًا مركبًا. |
| A-11 | **Needs Validation** | لا يوجد فهرس صريح يبدأ بـ`project_id` في pivot، لكن المحرك الفعلي وحجم البيانات وخطط الاستعلام غير معلومة. |
| A-12 | **Partially Resolved** | أضيفت تغطية لصلاحيات تعديل المشاريع والتسجيل، لكن تدفقات المهام وإدارة المستخدمين والعضوية والحذف ما زالت دون تغطية مماثلة. |
| A-13 | **Needs Validation** | حذف المالك قد يتسبب بحذف مشاريعه ومهامها بسبب قيود cascade؛ سياسة الاحتفاظ المطلوبة غير محددة. |

### النتائج المؤكدة

#### A-03 — إصلاح حماية لوحة التحكم والتحقق منه

- **الخطورة والحالة:** Medium — **Resolved**؛ كان غياب المصادقة مثبتًا قبل التغيير.
- **الملفات والأسطر:** [`routes/web.php`](../routes/web.php#L26)، [`DashboardController.php`](../app/Http/Controllers/DashboardController.php#L15)، [`User.php`](../app/Models/User.php#L11)، [`DashboardAuthorizationTest.php`](../tests/Feature/DashboardAuthorizationTest.php#L12).
- **التغيير والدليل:** أصبح هناك تعريف مصدر واحد لـ`GET /dashboard` باستخدام `DashboardController@index` وmiddleware `auth`. نتيجة `route:list` الفعلية: `GET|HEAD dashboard … DashboardController@index` مع `web` و`App\Http\Middleware\Authenticate` فقط. لا يطبق `User` واجهة `MustVerifyEmail`، لذلك لم يُضف `verified`.
- **الاختبارات الفعلية:** `DashboardAuthorizationTest.php`: 3 tests، 4 assertions، دون إخفاق. المجموعة الكاملة: 33 tests، 84 assertions، دون إخفاق. وتشمل الاختبارات تحويل الزائر إلى `login`، ونجاح وصول مستخدم مسجل غير موثق، ووجود تعريف واحد لمسار اللوحة في `routes/web.php`.
- **القيود:** تحقق الوصول تم عبر اختبارات Feature محلية بإعداد SQLite `:memory:`، لا عبر خادم أو قاعدة بيانات خارجية.

#### A-05 — تحميل علاقات المهام (Resolved)

- **الحالة والخطورة:** Resolved — Medium.
- **الملفات والأسطر:** [`TaskController.php`](../app/Http/Controllers/TaskController.php#L18)، [`TaskController.php`](../app/Http/Controllers/TaskController.php#L25)، [`tasks/index.blade.php`](../resources/views/tasks/index.blade.php#L64)، [`tasks/index.blade.php`](../resources/views/tasks/index.blade.php#L67)، [`tasks/mytasks.blade.php`](../resources/views/tasks/mytasks.blade.php#L63)، [`Task.php`](../app/Models/Task.php#L14)، [`Task.php`](../app/Models/Task.php#L18)، [`TaskListEagerLoadingTest.php`](../tests/Feature/TaskListEagerLoadingTest.php#L18).
- **العلاقات المعنية:** قائمة المسؤول تعرض `project.title` و`assignee.name` لكل مهمة؛ قائمة My Tasks تعرض `project.title`. أصبحت العلاقات اللازمة محملة مسبقًا عبر `with()` في Laravel 10.
- **القياس الفعلي:** باستخدام `DB::listen` وعدّ `SELECT` فقط، وثلاث مهام اختبارية في SQLite `:memory:`، انخفض Admin task list من **7 إلى 3**، وMy Tasks list من **4 إلى 2**.
- **الاختبارات:** اختباران و13 assertion في `TaskListEagerLoadingTest.php`، بما فيها التأكد من تحميل العلاقات. آخر PHPUnit كامل: **35 tests، 97 assertions، 0 failures**.
- **حدود القياس:** بيانات الاختبار محلية ومؤقتة؛ لم تُستخدم قاعدة إنتاج ولم يُقَس زمن الاستجابة.

#### A-06 — تحميل `teamProjects` لكل مستخدم أثناء حساب الإحصاء

- **الخطورة والتصنيف:** Medium — **Confirmed كنمط شيفرة؛ الأثر التشغيلي يحتاج قياسًا**.
- **الملفات والأسطر:** [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L20)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L23)، [`User.php`](../app/Models/User.php#L52).
- **السبب والدليل:** تُحمّل مجموعة `createdUsers` ثم تقرأ الحلقة `$user->teamProjects` لحساب إحصاءات المستخدمين المرتبطين بمشاريع. لا يظهر تحميل مسبق لهذه العلاقة في المسار.
- **الأثر:** قد ينفذ استعلامًا إضافيًا لكل مستخدم في القائمة؛ لم يُقَس العدد أو الزمن محليًا.
- **الإصلاح المقترح:** تحميل العلاقة مسبقًا أو إجراء تجميع مناسب في قاعدة البيانات، ثم قياس عدد الاستعلامات على بيانات اختبار معزولة.

#### A-08 — `down()` لا يعكس إضافة `created_by`

- **الخطورة والتصنيف:** Medium — **Confirmed**.
- **الملف والأسطر:** [`2026_08_18_010315_add_created_by_to_tasks_table.php`](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php#L16)، [`2026_08_18_010315_add_created_by_to_tasks_table.php`](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php#L26).
- **السبب والدليل:** `up()` يضيف عمود `created_by` ومفتاحه الأجنبي؛ جسم `down()` عند السطر 28 فارغ.
- **الأثر:** rollback لهذا الترحيل لا يعيد مخطط `tasks` إلى حالته السابقة، وقد يعطل مسار التراجع وإعادة التطبيق.
- **الإصلاح المقترح:** اجعل `down()` يحذف القيد والعمود بترتيب متوافق مع محرك قاعدة البيانات المستخدم، ثم اختبر rollback على قاعدة اختبار مؤقتة قبل أي نشر.

### نتائج تحتاج إلى حسم أو تحقق إضافي

#### A-04 — عمليات إدارية لا تربط المورد بمالك النطاق

- **الخطورة والتصنيف:** High — **Needs Validation** لأن سياسة صلاحيات Admin متعددة الحسابات لم تُحسم؛ غياب القيود في هذه الدوال مثبت من الشيفرة.
- **الملفات والأسطر:** [`ProjectController.php`](../app/Http/Controllers/ProjectController.php#L96)، [`TaskController.php`](../app/Http/Controllers/TaskController.php#L88)، [`TaskController.php`](../app/Http/Controllers/TaskController.php#L100)، [`TaskController.php`](../app/Http/Controllers/TaskController.php#L127)، [`ProjectUserController.php`](../app/Http/Controllers/ProjectUserController.php#L31)، [`ProjectUserController.php`](../app/Http/Controllers/ProjectUserController.php#L39)، [`ProjectUserController.php`](../app/Http/Controllers/ProjectUserController.php#L75)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L79)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L88)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L108)، [`routes/web.php`](../routes/web.php#L43).
- **السبب والدليل:** بعض المسارات محمية بدور `admin` فقط، بينما عمليات حذف المشروع وتعديل/حذف المهمة، إسناد أعضاء المشروع، وتعديل/حذف المستخدم تستخدم المورد المحمّل دون فحص مالكه. في المقابل، قوائم المشاريع والمهام والمستخدمين تُبنى على علاقات المستخدم الحالي (`projects` و`allTasksCreated` و`createdUsers`)، كما أن A-02 يعزل تعديل المشروع بملكيته. هذا دليل على نمط نطاق لكل Admin، لكنه لا يحسم أن كل عملية يجب أن تكون محصورة به.
- **الأثر:** إذا كان المقصود أن يدير كل Admin موارده فقط، يستطيع Admin آخر استهداف موارد خارج نطاقه وتعديلها أو حذفها أو تغيير العضوية/الإسناد. لم تُرسل طلبات تغيير محلية لإثبات الأثر على بيانات.
- **الإصلاح المقترح:** حسم سياسة الصلاحيات أولًا؛ إن كان العزل مطلوبًا، استخدم policy أو query scoping لكل مورد، واربط `project_id` و`assigned_to` و`user` بالـAdmin صاحب النطاق، ثم أضف اختبارات منع الوصول المتقاطع.
- **تحقق إضافي:** راجع متطلبات المنتج/المالك، ثم اختبر بقاعدة SQLite مؤقتة سجلين اصطناعيين لكل Admin؛ لا تستخدم بيانات تشغيل قائمة.

#### A-11 — فهرس `project_id` في جدول الربط غير ظاهر صراحةً

- **الخطورة والتصنيف:** Low — **Needs Validation**.
- **الملف والأسطر:** [`2026_08_10_231120_create_project_user_table.php`](../database/migrations/2026_08_10_231120_create_project_user_table.php#L15)، [`2026_08_10_231120_create_project_user_table.php`](../database/migrations/2026_08_10_231120_create_project_user_table.php#L18)، [`config/database.php`](../config/database.php#L66).
- **السبب والدليل:** المفتاح الأساسي المركب للجدول `project_user` مرتب على `(user_id, project_id)`، ولا يعرّف الترحيل فهرسًا منفصلًا يبدأ بـ`project_id`. الإعدادات تدعم أكثر من محرك، وملف `.env` الفعلي لم يُقرأ.
- **الأثر:** قد تتأثر عمليات البحث/الحذف المرتبطة بـ`project_id` حسب المحرك وحجم البيانات والفهارس الموجودة فعليًا. لا يوجد قياس أو خطة تنفيذ تثبت بطئًا حاليًا.
- **الإصلاح المقترح:** تحقق من المحرك والفهارس الفعلية وخطة الاستعلام في بيئة آمنة، ثم أضف فهرسًا فقط إذا دعمت القياسات ذلك.

#### A-13 — سياسة حذف بيانات المالك غير محسومة

- **الخطورة والتصنيف:** Medium — **Needs Validation**، وليست ثغرة مؤكدة.
- **الملفات والأسطر:** [`ProfileController.php`](../app/Http/Controllers/ProfileController.php#L43)، [`2026_08_10_225044_create_projects_table.php`](../database/migrations/2026_08_10_225044_create_projects_table.php#L16)، [`2026_08_10_234420_create_tasks_table.php`](../database/migrations/2026_08_10_234420_create_tasks_table.php#L16).
- **السبب والدليل:** حذف حساب المستخدم يحذف المشاريع المملوكة له بسبب `onDelete('cascade')`، وحذف المشروع يحذف المهام التابعة له أيضًا. لم تُحدد سياسة الاحتفاظ أو الأرشفة في الأدلة المتاحة.
- **الأثر:** قد تُحذف بيانات مشروع ومهامه عند حذف حساب المالك. لا يمكن وصف هذا بأنه خطأ قبل تأكيد متطلبات الاحتفاظ.
- **الإصلاح المقترح:** حدد سياسة المنتج (حذف نهائي، نقل ملكية، أو أرشفة) واختبرها على بيانات مؤقتة قبل تعديل القيود.

### تحسينات موصى بها دون إثبات أثر تشغيلي

#### A-07 — قوائم غير محدودة وحسابات في الذاكرة

- **الخطورة والتصنيف:** Medium — **Hardening**.
- **الملفات والأسطر:** [`TaskController.php`](../app/Http/Controllers/TaskController.php#L18)، [`TaskController.php`](../app/Http/Controllers/TaskController.php#L23)، [`DashboardController.php`](../app/Http/Controllers/DashboardController.php#L18)، [`DashboardController.php`](../app/Http/Controllers/DashboardController.php#L25).
- **الدليل والسبب:** العلاقات تُقرأ كمجموعات كاملة قبل استخدام `take(3)` في لوحة التحكم، وتُحسب المهام المتأخرة والقادمة عبر تصفية Collection بعد تحميلها. لا يوجد pagination في المسارات التي راجعتها.
- **الأثر:** استهلاك الذاكرة ووقت العرض قد يزيد مع نمو البيانات؛ لم يُعرف حجم البيانات أو يقس الأثر.
- **التوصية:** استخدم pagination للقوائم واستعلامات مجمعة/مصفاة للعدادات، بعد قياس احتياج المنتج.

#### A-09 — عدم التحقق الصريح من قيمة الدور في واجهات المسؤول

- **الخطورة والتصنيف:** Low — **Hardening**.
- **الملفات والأسطر:** [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L48)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L60)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L88)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L99)، [`2014_10_12_000000_create_users_table.php`](../database/migrations/2014_10_12_000000_create_users_table.php#L20).
- **الدليل والسبب:** الإنشاء والتحديث يخزنان `$request->role` من دون قاعدة تحقق، بينما المخطط يقيّد الدور بـ`admin` أو `user`. المسارات محمية بـ`auth,admin`، لذلك لا يثبت هذا مسار تصعيد صلاحيات لمستخدم غير مسؤول.
- **الأثر:** قد يسبب الإدخال غير الصالح خطأ قاعدة بيانات بدل أخطاء تحقق واضحة.
- **التوصية:** تحقق من الدور باستخدام قائمة القيم المعتمدة واحفظ البيانات المتحقق منها فقط.

#### A-10 — إسناد أعضاء مكررين قد يفشل عند المفتاح المركب

- **الخطورة والتصنيف:** Low — **Hardening**.
- **الملفات والأسطر:** [`ProjectUserController.php`](../app/Http/Controllers/ProjectUserController.php#L33)، [`ProjectUserController.php`](../app/Http/Controllers/ProjectUserController.php#L39)، [`2026_08_10_231120_create_project_user_table.php`](../database/migrations/2026_08_10_231120_create_project_user_table.php#L18).
- **الدليل والسبب:** التحقق يثبت وجود كل User فقط، ثم يستدعي `attach`؛ لا توجد قاعدة `distinct` أو حماية خادمية من الارتباط السابق. المفتاح الأساسي `(user_id, project_id)` يمنع تكرار الصف. واجهة الاختيار تخفي الأعضاء المرتبطين، لكن ذلك لا يمنع طلبًا معدلًا.
- **الأثر:** قد يفشل طلب مسؤول يعيد إرسال عضو أو يكرر معرّفًا، مع خطأ قيد بدل استجابة تحقق واضحة. لم يُنفذ طلب مكرر.
- **التوصية:** اجعل العملية آمنة عند إعادة الإرسال، وتحقق من التكرار والعضوية القائمة مع اختبار حالات الحدود.

### نقص تغطية الاختبارات

**A-12 — Low — Confirmed جزئيًا:** يوجد الآن [`ProjectAuthorizationTest.php`](../tests/Feature/ProjectAuthorizationTest.php#L14) بخمس حالات تغطي ضيفًا، مستخدمًا غير مسؤول، مسؤولًا يعدّل مشروعه، محاولة تعديل مشروع مسؤول آخر، وعدم تغيير المالك. كما يتحقق [`RegistrationTest.php`](../tests/Feature/Auth/RegistrationTest.php#L20) من دور `user` بعد التسجيل. لكن لم أجد اختبارات Feature تغطي CRUD المهام وملكية المهام، إنشاء/حذف المشاريع، إسناد وإلغاء إسناد أعضاء المشاريع، حدود نطاق Admin في إدارة المستخدمين، middleware التحقق بلوحة التحكم، أو عدد استعلامات الأداء. نجاح مجموعة الاختبارات لا يغطي هذه المسارات غير المختبرة.

### نتائج False Positive / لم تثبت كمشكلة

- **CORS wildcard — False Positive ضمن المسارات الحالية:** `allowed_origins` مضبوط على `*` لكن `supports_credentials=false`، والمسار الظاهر في `routes/api.php` محمي بـ`auth:sanctum`. لم يظهر مسار API حساس غير محمي يثبت أثرًا.
- **XSS في القوالب المفحوصة — لم تثبت:** مخرجات بيانات القوالب المقروءة تستخدم `{{ ... }}` المهربة. استخدام `{!! $attributes->merge(...) !!}` في مكوّن `text-input` يخرج `ComponentAttributeBag` من Laravel، وليس دليلًا بحد ذاته على طباعة محتوى مستخدم خام.
- **A-01 وA-02 في التقرير التاريخي:** ليستا False Positive؛ كانتا مشكلتين في الحالة السابقة، وتظهران الآن محلولتين وفق الشيفرة والاختبارات الحالية.

### نتائج الاختبارات والتحقق الفعلي

تبقى النتيجة التاريخية التي أُضيفت سابقًا دون تغيير: بعد تثبيت حزم npm وتنفيذ `npm run build` وإنشاء `public/build/manifest.json`، سُجلت **25 tests passed، 61 assertions، 0 failures، Duration: 2.71 seconds**. لم أعد تنفيذ تثبيت npm أو البناء في هذه المراجعة.

وفي هذه المراجعة شُغلت مجموعة PHPUnit الحالية:

- **الأمر:** `.\vendor\bin\phpunit.bat --do-not-cache-result`
- **النتيجة الفعلية:** `OK (30 tests, 80 assertions)`
- **الإخفاقات:** 0
- **المدة والذاكرة:** 17.474 ثانية، 44.00 MB
- **الإصدارات التي أظهرها التشغيل:** PHPUnit 10.5.64، PHP 8.3.0
- **قاعدة الاختبار:** `phpunit.xml` يحدد SQLite `:memory:`؛ لم تُستخدم قاعدة دائمة.

والتحقق الفعلي لمسار لوحة التحكم:

- **الأمر:** `php artisan route:list --path=dashboard -v`
- **المخرجات ذات الصلة:** `GET|HEAD dashboard … DashboardController@index`، والـmiddleware الظاهر `web` فقط.
- **النتيجة:** تأكد تسجيل المسار دون `auth` و`verified`. لم يُرسل طلب HTTP ولم تُختبر استجابة زائر.

### القيود وما لم يمكن التحقق منه

- لم أقرأ `.env` أو أسرار البيئة؛ لذلك لا يمكن تأكيد محرك قاعدة البيانات الفعلي أو إعداد `APP_DEBUG` والكوكيز في التشغيل. ملف `.env.example` يعرض قيمًا افتراضية منها `APP_DEBUG=true` و`DB_CONNECTION=mysql`؛ هذه ليست دليلًا على إعداد الإنتاج. يلزم التحقق من إعداد النشر، خصوصًا `APP_DEBUG=false` وفرض HTTPS على كوكي الجلسة.
- لا يمكن تأكيد سياسة تعدد مسؤولي النظام أو سياسة الاحتفاظ ببيانات المالك من الشيفرة وحدها؛ لذلك بقي A-04 وA-13 ضمن Needs Validation.
- لم تُقَس أعداد الاستعلامات أو أزمنة الاستجابة، ولم تُشغّل اختبارات حمل. درجات الأداء تعبّر عن مخاطر بنيوية لا عن أرقام تشغيلية.
- لا يختبر نجاح PHPUnit كل النتائج أعلاه؛ تغطي الاختبارات الحالية تدفقات مصادقة وملف شخصي وتسجيلًا وتفويض تعديل المشاريع، لكن تبقى تغطية المهام والعضوية ونطاق المسؤول ناقصة.
- لم تُجر أي تعديلات على التطبيق أو قاعدة البيانات أو الاختبارات أو الإعدادات. التغيير في هذه المراجعة محصور بإضافة هذا القسم إلى التقرير.
