# تقرير التدقيق الشامل — Laravel TaskDock

**تاريخ التدقيق الأولي:** 2026-12-07
**آخر تحديث للتقرير:** 2026-12-09
**النطاق:** يتضمن التقرير سجل التدقيق الساكن الأولي، ثم نتائج الإصلاحات والتحقق المحلي اللاحقة الموثقة أدناه. لم تُعد الاختبارات أو يُتصل بقاعدة البيانات أثناء تحرير هذا التقرير.
**المهارات المستخدمة:** `laravel-owasp-security`، `performance-audit`، `laravel-database-optimization`، `laravel-patterns`، `laravel-testing`.

## الملخص التنفيذي

مرّ المشروع بمرحلتين: تدقيق أولي كشف مشكلات ومخاطر، ثم إصلاحات وتحسينات نُفذت وتحقّق منها باختبارات أو قياسات محلية. أصبحت A-01 وA-02 وA-03 وA-05 وA-06 **Resolved**؛ وتتضمن A-05 وA-06 قياسات لاستعلامات القوائم على SQLite in-memory. لا تعني هذه الإصلاحات أن المشروع خالٍ من كل المشكلات الأمنية أو جاهز للإنتاج بالكامل. ما زالت A-04 وA-11 وA-13 بحاجة إلى تحقق أو قرارات إضافية، وA-12 **Partially Resolved** مع بقاء تغطية الاختبارات ناقصة، كما تبقى نتائج أخرى موثقة أدناه.

**الأعداد والتصنيفات حسب الخطورة أدناه تخص التدقيق الأولي، وهي سجل تاريخي:** Critical: 1، High: 1، Medium: 7، Low: 4.
**التصنيف الأولي التاريخي:** 10 نتائج مؤكدة من الشيفرة، و3 نتائج محتملة تعتمد على سياسة عزل المسؤولين أو محرك/بيانات التشغيل. لا يثبت ذلك وجود استغلال حي.

## النتائج مرتبة حسب الأولوية

### A-01 — التسجيل العام ينشئ حسابات بصلاحية مسؤول (الوصف التاريخي قبل الإصلاح)

- **الخطورة:** Critical
- **التصنيف:** مؤكدة
- **الموقع:** [routes/auth.php](../routes/auth.php#L18)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L33)، [2014_10_12_000000_create_users_table.php](../database/migrations/2014_10_12_000000_create_users_table.php#L20)، [AdminMiddleware.php](../app/Http/Middleware/AdminMiddleware.php#L18)
- **الحالة الحالية:** Resolved. الوصف والدليل والأثر أدناه يصفون الحالة التاريخية قبل الإصلاح، ولم يُرسل طلب HTTP في مرحلة التدقيق الأولي. تحقق الإصلاح لاحقًا باختبار التسجيل الذي يؤكد دور `user`، كما هو موثق في قسم الاختبارات.
- **الوصف التاريخي قبل الإصلاح والدليل:** مسار التسجيل ضمن مجموعة `guest` ومتاح لغير المسجلين. كان `RegisteredUserController::store` يتحقق من الاسم والبريد وكلمة المرور ثم ينشئ المستخدم دون تمرير `role`. وكان مخطط `users.role` يحدد القيمة الافتراضية `admin`، ويمنح `AdminMiddleware` صلاحية الوصول بمجرد تطابق الدور مع `admin`.
- **الأثر التاريخي قبل الإصلاح:** كان بإمكان زائر يسجل حسابًا جديدًا الحصول على صلاحيات المسؤول، بما فيها الوظائف المحمية بوسيط `admin`.
- **الإصلاح المقترح في التدقيق الأولي (نُفّذ لاحقًا):** اجعل التسجيل العام ينشئ دورًا محدودًا بصورة صريحة ومضمونة على الخادم، ولا تعتمد على قيمة افتراضية إدارية في المخطط. اختبر أن التسجيل لا يمنح الدور الإداري، مع إبقاء إنشاء المسؤولين ضمن مسار موثوق ومصرّح به.

### A-02 — تعديل المشاريع لا يتطلب تسجيل الدخول أو صلاحية مناسبة (الوصف التاريخي قبل الإصلاح)

- **الخطورة:** High
- **التصنيف:** مؤكدة
- **الموقع:** [web.php](../routes/web.php#L44)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L64)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L73)
- **الحالة الحالية:** Resolved. الوصف والدليل والأثر أدناه يصفون الحالة التاريخية قبل الإصلاح؛ عدم إرسال طلب HTTP كان خاصًا بمرحلة التدقيق الأولي. تحقق الإصلاح لاحقًا باختبارات Feature الموثقة لتفويض المشروع وملكيته.
- **الوصف التاريخي قبل الإصلاح والدليل:** لم يكن مسارا `projects.edit` و`projects.update` يعرّفان `auth` أو `admin`، بخلاف مسارات إنشاء المشروع وحذفه في الملف نفسه. كان المتحكم يأخذ المشروع بواسطة model binding ويحدّثه دون فحص مالكه أو تفويض على المورد، كما كان يعيّن `user_id` إلى `auth()->id()` أثناء التحديث.
- **الأثر التاريخي قبل الإصلاح:** كان بإمكان مستخدم مسجل عادي تعديل مشروع لا يملكه ونقل ملكيته إليه. كما أن صفحة التعديل لم تكن تتطلب مصادقة، ما قد يكشف بيانات المشروع.
- **الإصلاح المقترح في التدقيق الأولي (نُفّذ لاحقًا):** فرض المصادقة والتفويض على مساري العرض والتحديث، وربط التحقق بمالك المشروع أو سياسة وصول واضحة. لا تغيّر المالك ضمن تحديث بيانات المشروع إلا في عملية نقل ملكية مصرح بها.

### A-03 — تعريف مكرر لمسار لوحة التحكم (تم الإصلاح)

- **الخطورة:** Medium
- **الحالة:** Resolved.
- **الموقع:** [web.php](../routes/web.php#L26)، [DashboardController.php](../app/Http/Controllers/DashboardController.php#L15)، [User.php](../app/Models/User.php#L11)، [DashboardAuthorizationTest.php](../tests/Feature/DashboardAuthorizationTest.php#L12).
- **الوصف والدليل:** كان `GET /dashboard` معرّفًا مرتين، ما سمح للتعريف الأخير بإزالة حماية المسار. أزيل التكرار وأصبح التعريف الوحيد يربط `DashboardController@index` بوسيط `auth`. لا يطبق `User` واجهة `MustVerifyEmail`، لذلك لم يُضف وسيط `verified`.
- **الأثر الحالي:** اختُبر أن الزائر يُحوّل إلى صفحة الدخول، وأن المستخدم المسجل غير موثق يستطيع فتح لوحة التحكم.
- **التحقق الفعلي في تشغيل سابق:** الاختبارات المركزة نجحت: 3 tests، 4 assertions. المجموعة الكاملة آنذاك: 33 tests، 84 assertions، 0 failures. وأظهر `php artisan route:list --path=dashboard -v` تعريفًا واحدًا مع `DashboardController@index` ووسيطَي `web` و`Authenticate`. هذه نتيجة تاريخية وليست أحدث تشغيل.

### A-04 — عمليات المسؤول لا تقيّد الموارد بمالكها أو نطاقه

- **الخطورة:** Medium
- **التصنيف:** محتملة — تتوقف على ما إذا كان لكل مسؤول نطاق بيانات مستقل
- **توضيح التصنيف:** Medium هو تقييم سجل التدقيق الأولي. تصنيف إعادة التدقيق الحالي هو High بسبب الأثر المحتمل إذا كان عزل موارد كل مسؤول مطلوبًا؛ بقيت الحالة Needs Validation لأن سياسة المنتج لم تُحسم. هذا اختلاف بين تقييمين مرحليين، وليس دليلًا جديدًا يحسم السياسة.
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

- **الاختبارات:** `TaskListEagerLoadingTest.php`: اختباران و13 assertion. تطابقت أعداد تشغيل كامل سابق مع أحدث تشغيل موثق أدناه: 35 tests، 97 assertions، 0 failures.
- **حدود القياس:** هذه أعداد `SELECT` فقط في اختبارات SQLite in-memory؛ لم يُقَس زمن الاستجابة ولم تُستخدم قاعدة إنتاج.

### A-06 — استعلامات N+1 في صفحة إدارة المستخدمين (تم الحل)

- **الخطورة:** Medium
- **الحالة الحالية:** Resolved. كان السبب الأصلي قراءة `teamProjects` كسولًا لكل مستخدم في الحلقة.
- **الموقع:** [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L21)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L22)، [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L27)، [User.php](../app/Models/User.php#L52).
- **الإصلاح المتحقق منه:** تُحمّل علاقة `teamProjects` مسبقًا مع مجموعة المستخدمين:

  ```php
  $users = auth()->user()
      ->createdUsers()
      ->with('teamProjects')
      ->get();
  ```

- **After:** على SQLite in-memory وبيانات اصطناعية، مع مقارنة الإحصاءات الوظيفية نفسها:

  | Metric | Before | After |
  |---|---:|---:|
  | SELECT queries | 5 | 2 |
  | Total SQL Query Time | 0.76 ms | 0.26 ms |
  | Users with projects | 3 | 3 |
  | Users without projects | 1 | 1 |

- انخفض عدد الاستعلامات **60%**، وانخفض مجموع أزمنة استعلامات SQL نحو **65.8%**. بقيت نتائج أعداد المستخدمين ذوي المشاريع وبدونها متطابقة.
- لا تُستخدم مدة تنفيذ Controller للمقارنة؛ تأثر قياس التشغيل الأول بوقت الإقلاع البارد لـLaravel. المقارنة هي لعدد الاستعلامات ومجموع أزمنة استعلامات SQL فقط، وليست زمن استجابة الصفحة.
- أُضيف لاحقًا [اختبار تراجع AdminCreatedUserEagerLoadingTest.php](../tests/Feature/AdminCreatedUserEagerLoadingTest.php)، يقارن عدد استعلامات `SELECT` عند طلب القائمة بمستخدم واحد ثم بأربعة مستخدمين، ويتأكد أن العدد لا ينمو مع زيادة المستخدمين. كما يتحقق من تحميل العلاقة وبقاء إحصاءات المستخدمين ومحتوى العلاقة المتوقع. لا يثبت الاختبار رقمًا ثابتًا لعدد الاستعلامات.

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
- **الحالة الحالية:** **Resolved**. وصف المشكلة التالي تاريخي ويشرح الحالة قبل الإصلاح.
- **الوصف والدليل التاريخي قبل الإصلاح:** كان `up()` يضيف العمود والمفتاح الأجنبي `created_by` إلى `tasks`، بينما كان `down()` فارغًا ولا يحذف العمود أو القيد.
- **الأثر:** لا يعيد rollback المخطط إلى الحالة السابقة، وقد يعرقل التراجع أو إعادة تطبيق الترحيل في بيئات النشر.
- **الإصلاح والتحقق الحاليان:** يزيل `down()` المفتاح الأجنبي قبل العمود في المحركات غير SQLite، ويتجاوز إسقاط المفتاح المنفصل على SQLite ثم يزيل العمود. يختبر [CreatedByMigrationTest.php](../tests/Feature/CreatedByMigrationTest.php) وجود العمود قبل rollback وبعد إعادة تطبيق الترحيل، باستخدام SQLite in-memory. لم يُختبر مسار rollback على محركات أخرى.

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

### A-12 — نقص تغطية اختبارات الوظائف (تغطية جزئية لاحقًا)

- **الخطورة:** Low
- **التصنيف:** مؤكدة
- **الحالة الحالية:** **Partially Resolved**؛ أضيفت تغطية لبعض المسارات، لكن اختبارات CRUD والملكية والعضوية ونطاق Admin ما زالت ناقصة.
- **الموقع:** [RegistrationTest.php](../tests/Feature/Auth/RegistrationTest.php#L20)، [ProfileTest.php](../tests/Feature/ProfileTest.php#L13)، [ProjectAuthorizationTest.php](../tests/Feature/ProjectAuthorizationTest.php#L14)، [DashboardAuthorizationTest.php](../tests/Feature/DashboardAuthorizationTest.php#L12)، [TaskListEagerLoadingTest.php](../tests/Feature/TaskListEagerLoadingTest.php#L18)، [ExampleTest.php](../tests/Unit/ExampleTest.php#L12).
- **الوصف والدليل:** في التدقيق الأولي كانت الاختبارات تغطي المصادقة والتسجيل وإعادة تعيين كلمة المرور والتحقق من البريد والملف الشخصي وأمثلة الوحدة، دون تغطية وظيفية للمشاريع أو المهام. أضيفت لاحقًا اختبارات لدور التسجيل، وتفويض تعديل المشاريع، وحماية لوحة التحكم، وتحميل علاقات قوائم المهام. ما زالت CRUD المهام وملكية المهام، إنشاء/حذف المشاريع، إسناد أعضاء المشاريع، وحدود نطاق Admin في إدارة المستخدمين بلا تغطية مماثلة.
- **نتيجة التشغيل:** نجحت مجموعة الاختبارات في التشغيل المسجل أدناه. هذه النتيجة لا تعني أن الوظائف غير المغطاة قد اختُبرت.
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

هذه النتيجة التاريخية تثبت نجاح الاختبارات الموجودة وقتها فقط، ولم تكن تغطي A-01 أو A-02 أو A-03 أو A-05 أو A-06. أُضيفت لاحقًا اختبارات وقياسات لـA-05 وA-06، والنتيجة الأحدث موثقة في قسم نتائج الاختبارات أدناه.

### ترتيب التحقق والأولوية

| الترتيب | النتيجة | الأولوية | الحالة | سبب الأولوية |
|---:|---|---|---|---|
| 1 | A-01 — دور المسؤول عند التسجيل العام | Critical | Resolved؛ فُرض دور `user` واختُبر | في الحالة الأولية، مسار عام مرر إنشاء المستخدم إلى قيمة مخطط افتراضية تمنح صلاحيات إدارية. |
| 2 | A-02 — تعديل المشاريع بلا مصادقة/تفويض | High | Resolved؛ أضيفت حماية وملكية واختبارات | في الحالة الأولية، مسارا التعديل بلا وسيط حماية ولا فحص ملكية. |
| 3 | A-03 — تعريف لوحة التحكم المكرر | Medium | Resolved؛ تعريف واحد مع `auth` واختبارات | في الحالة الأولية، التعريف الأخير أزال حماية المسار. |
| 4 | A-05 — N+1 في قوائم المهام | Medium | Resolved؛ SELECT انخفض من 7 إلى 3 ومن 4 إلى 2 | حُمّلت العلاقات المستخدمة مسبقًا، وأُثبتت المقارنة باختبار على SQLite in-memory. |
| 5 | A-06 — N+1 في قائمة المستخدمين | Medium | Resolved؛ SELECT من 5 إلى 2 ومجموع أزمنة استعلامات SQL من 0.76 إلى 0.26 ms | حُمّلت `teamProjects` مسبقًا، وبقيت إحصاءات المستخدمين متطابقة. |

### أدلة التحقق لكل نتيجة

> توثق ملاحظات A-01 إلى A-03 أدناه الأدلة والحالة قبل الإصلاحات؛ الحالة الحالية ونتائج التحقق اللاحقة موثقة في جدول إعادة التدقيق والقسم الخاص بالمهارات المثبتة.

#### A-01 — التسجيل العام ينشئ حسابًا بدور مسؤول

- **الملفات والأسطر:** [routes/auth.php](../routes/auth.php#L18)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L33)، [RegisteredUserController.php](../app/Http/Controllers/Auth/RegisteredUserController.php#L39)، [2014_10_12_000000_create_users_table.php](../database/migrations/2014_10_12_000000_create_users_table.php#L20)، [AdminMiddleware.php](../app/Http/Middleware/AdminMiddleware.php#L18).
- **السبب الفعلي:** `POST /register` داخل مجموعة `guest`. قواعد التحقق لا تتضمن `role`، وبيانات `User::create` لا تمررها؛ بينما ترحيل `users` يجعل الدور الافتراضي `admin`، ويعتمد وسيط المسؤول على هذا الدور.
- **الدليل والحالة في التدقيق الأولي:** السلسلة بين المسار والمتحكم والمخطط والوسيط مؤكدة من الشيفرة؛ لم يُرسل طلب تسجيل HTTP في تلك المرحلة. تحقق الإصلاح لاحقًا باختبار التسجيل الموثق الذي يؤكد دور `user` بعد الإنشاء. لا يمكن تأكيد مخطط قاعدة محلية غير معزولة من هذا الفحص الساكن.
- **الأثر:** إذا كان المخطط المحلي مطبقًا كما هو، يحصل التسجيل العام على صلاحيات المسؤول.
- **التحقق المقترح في المرحلة الأولية:** كان يلزم اختبار ناتج التسجيل على قاعدة مؤقتة معزولة؛ تحقق لاحقًا من الدور باختبار Feature، دون استخدام قاعدة إنتاج أو بيانات مستخدمين قائمة.

#### A-02 — مسارا تعديل المشروع بلا مصادقة أو تفويض على المورد

- **الملفات والأسطر:** [web.php](../routes/web.php#L44)، [web.php](../routes/web.php#L46)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L64)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L73)، [ProjectController.php](../app/Http/Controllers/ProjectController.php#L81).
- **السبب الفعلي:** مسارا العرض والتحديث لا يعلنان `auth` أو `admin`. `edit` يعرض المشروع المعطى، و`update` يتحقق من حقول المحتوى فقط ثم يحدّث المشروع دون policy أو فحص ملكية، ويعيّن `user_id` إلى المستخدم الحالي.
- **الدليل والحالة في التدقيق الأولي:** غياب الوسيط وفحص الملكية كان ظاهرًا في تعريف المسارات والمتحكم؛ ولم يُرسل طلب HTTP يدوي أو ينفذ تحديث على بيانات في تلك المرحلة. بعد الإصلاح، تحققت اختبارات Feature الموثقة من المصادقة والصلاحيات وملكية المشروع وعدم تغيير المالك.
- **الأثر:** يستطيع مستخدم مسجل تعديل مشروع خارج ملكيته ونقل المالك إلى حسابه؛ كما يمكن فتح صفحة التعديل دون مصادقة.
- **التحقق المقترح في المرحلة الأولية:** اختبار مشروع مملوك لحساب آخر مع زائر ومستخدم عادي ومسؤول؛ نُفذت لاحقًا اختبارات Feature لهذه الحالات على بيئة الاختبار الموثقة.

#### A-03 — تكرار مسار لوحة التحكم يبدل المسار المحمي (Resolved)

- **الملفات والأسطر:** كان التكرار الأولي في [web.php](../routes/web.php#L26) و[web.php](../routes/web.php#L38)، مع سلوك التسجيل في [RouteCollection.php](../vendor/laravel/framework/src/Illuminate/Routing/RouteCollection.php#L65). الإصلاح والاختبار الحاليان في [web.php](../routes/web.php#L26) و[DashboardAuthorizationTest.php](../tests/Feature/DashboardAuthorizationTest.php#L12).
- **السبب السابق:** سجلت النسخة الأولية المسار `GET /dashboard` مرتين؛ استبدل التسجيل اللاحق التعريف المحمي بآخر دون `auth` و`verified`.
- **الإصلاح والتحقق:** أزيل التكرار وأصبح للمسار تعريف واحد مع `auth`. الاختبارات المركزة نجحت (3 tests، 4 assertions)، والمجموعة الكاملة وقت الإصلاح سجلت 33 tests و84 assertions دون إخفاق. أظهر `route:list` بعد الإصلاح تعريفًا واحدًا مع `web` و`Authenticate`.
- **الأثر قبل الإصلاح:** لم يكن الزائر مطالبًا بتسجيل الدخول للوصول إلى لوحة التحكم. لا يطبق `User` واجهة `MustVerifyEmail`، لذلك لم يُضف `verified`.

#### A-05 — N+1 في قوائم المهام (تم الحل والتحقق)

- **الحالة والخطورة:** Resolved — Medium.
- **الملفات والأسطر:** [TaskController.php](../app/Http/Controllers/TaskController.php#L18)، [TaskController.php](../app/Http/Controllers/TaskController.php#L25)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L64)، [tasks/index.blade.php](../resources/views/tasks/index.blade.php#L67)، [tasks/mytasks.blade.php](../resources/views/tasks/mytasks.blade.php#L63)، [Task.php](../app/Models/Task.php#L14)، [Task.php](../app/Models/Task.php#L18)، [User.php](../app/Models/User.php#L56)، [User.php](../app/Models/User.php#L64)، [TaskListEagerLoadingTest.php](../tests/Feature/TaskListEagerLoadingTest.php#L18).
- **العلاقات التي كانت تُحمّل كسولًا:** `Task::project` في قائمتي المسؤول وMy Tasks، و`Task::assignee` في قائمة المسؤول. تظهر قراءتها داخل حلقات العرض في `tasks/index.blade.php` و`tasks/mytasks.blade.php`.
- **التغيير:** يستخدم `TaskController@index` eager loading لـ`project` و`assignee`، بينما يحمل `myTasks` علاقة `project` فقط لأنها العلاقة المستخدمة في ذلك العرض.
- **طريقة القياس ونتيجته:** سُجلت استعلامات `SELECT` عبر `DB::listen` أثناء طلب كل صفحة، مع ثلاث مهام ومشروع ومكلّف اصطناعيين، باستخدام إعداد PHPUnit وSQLite `:memory:`. Admin task list: **7 قبل / 3 بعد**. My Tasks list: **4 قبل / 2 بعد**. استخدمت الاختبارات البيانات والظروف نفسيهما للمقارنة، ولم يُقَس زمن الاستجابة.
- **الاختبارات الفعلية:** `TaskListEagerLoadingTest.php`: اختباران و13 assertion؛ تتحقق أيضًا من أن العلاقات المطلوبة محمّلة. تشغيل سابق كامل لـPHPUnit: **35 tests، 97 assertions، 0 failures**؛ أحدث تشغيل موثق في قسم النتائج أدناه.
- **حدود التحقق:** النتائج تخص استعلامات `SELECT` في قاعدة اختبار مؤقتة، ولا تمثل قياسًا على قاعدة إنتاج أو استنتاجًا عن زمن الاستجابة.

#### A-06 — N+1 في إحصاء ارتباط المستخدمين بالمشاريع (Resolved)

- **النتيجة الأولية:** كان المتحكم يجلب `createdUsers` ثم يصل إلى `$user->teamProjects` داخل الحلقة؛ العلاقة `belongsToMany` في [User.php](../app/Models/User.php#L52) لم تكن محملة مسبقًا، ما أدى إلى استعلام إضافي لكل مستخدم.
- **الحالة الحالية والدليل:** **Resolved**. يستخدم [AdminCreatedUserController.php](../app/Http/Controllers/AdminCreatedUserController.php#L21) و[L22](../app/Http/Controllers/AdminCreatedUserController.php#L22) `createdUsers()->with('teamProjects')->get()`، ثم يستعمل الحلقة العلاقة المحملة عند [السطر 27](../app/Http/Controllers/AdminCreatedUserController.php#L27).
- **After:** باستخدام SQLite in-memory وبيانات اصطناعية، انخفض عدد `SELECT` من 5 إلى 2، ومجموع أزمنة استعلامات SQL من 0.76 ms إلى 0.26 ms. بقي `Users with projects` عند 3 و`Users without projects` عند 1 في القياسين؛ أي إن النتائج الوظيفية متطابقة.
- **نسبة الانخفاض:** 60% في عدد الاستعلامات ونحو 65.8% في مجموع أزمنة استعلامات SQL.
- **طريقة المقارنة وحدودها:** استُبعد زمن تنفيذ Controller لأن التشغيل الأول تأثر بالإقلاع البارد لـLaravel. لا تمثل هذه الأرقام زمن استجابة الصفحة أو قياسًا على قاعدة إنتاج.

### حدود التحقق الأولي (تاريخية)

- في مرحلة التحقق الأولية لم أنفذ طلبات HTTP أو اختبارات إضافية لهذه النتائج؛ تجنبًا لاستخدام قاعدة بيانات غير معزولة أو تغيير بيانات، ولعدم افتراض أن بيئة الاختبار المحلية منفصلة عن الإنتاج. أُضيفت لاحقًا اختبارات وقياسات معزولة لـA-05 وA-06.
- كلمة **Confirmed** في الجدول تعني أن سبب النتيجة ظاهر ومثبت من مصدر المشروع أو آلية Laravel؛ ولا تعني أن استغلالًا أو أداءً مقاسًا قد ثبت عمليًا.
- نتيجة الاختبارات السابقة (25 tests passed، 61 assertions، 0 failures، 2.71 ثانية) محفوظة كما هي؛ لم تكن تغطي السلوكيات المحددة وقتها.

## نتائج راجعتها ولم أعدّها ثغرات مؤكدة

- **CORS wildcard — False Positive ضمن الأدلة المتاحة:** يسمح [cors.php](../config/cors.php#L22) بأي origin لمسارات API، لكن `supports_credentials` معطل، والمسار الوحيد الظاهر في [api.php](../routes/api.php#L17) محمي بـ`auth:sanctum`. لم يظهر من الشيفرة المتاحة مسار API حساس غير محمي يثبت أثرًا عمليًا. يلزم إعادة التقييم إذا أضيفت واجهات أو تغيّر أسلوب المصادقة.
- مخرجات Blade المستخدمة في القوالب التشغيلية التي تمت مراجعتها تستخدم `{{ ... }}` المهربة. لم أعتبر النصوص المعروضة منها دليلًا على XSS.

## القيود وما لم يمكن التحقق منه

- لم أُعِد تشغيل الاختبارات أو القياسات أثناء تحديث التقرير بتاريخ 2026-12-08؛ أرقام الاختبارات والقياسات المعروضة مأخوذة من عمليات التحقق السابقة الموثقة. لم أتحقق بشكل مستقل من قاعدة البيانات التي استخدمها تشغيل الاختبارات، لذا لا أستنتج منه استخدام قاعدة معزولة.
- لم يُقرأ ملف `.env` لتجنب كشف أسرار أو قيم تشغيل فعلية. لذلك لم يمكن تأكيد محرك قاعدة البيانات الفعلي، إعداد `APP_DEBUG` الفعلي، إعدادات الكوكيز، أو إعدادات الخدمات الخارجية.
- في مرحلة التدقيق الأولي لم تُنفذ قياسات SQL. لاحقًا قيس A-05 وA-06 على SQLite in-memory وبيانات اختبار/اصطناعية، كما هو موثق في قسم إعادة التدقيق؛ لا تمثل تلك القياسات زمن استجابة الصفحة أو أداء الإنتاج. ولم تشمل المراجعة قياس خطط التنفيذ أو اختبارات حمل، كما أن نجاح مجموعة الاختبارات لا يغطي كل المسارات الأمنية أو الوظيفية.
- نتائج عزل بيانات المسؤولين، وفهارس قاعدة البيانات، وحذف بيانات مالك الحساب تعتمد على قرارات المنتج ومحرك/بيانات التشغيل، وقد صُنفت «محتملة» بدل الجزم بها.

**حالة التدقيق الأولي (تاريخيًا):** اكتمل التدقيق الساكن في مرحلته الأولى. نُفذت بعده إصلاحات فعلية واختبارات وقياسات محلية موثقة في هذا التقرير.

## Installed Skills Re-Audit – 2026-12-08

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
- لم تُنفّذ migrations يدويًا على قاعدة دائمة أو إنتاجية، ولم تُرسل طلبات إلى خادم خارجي أو تُجر اختبارات حمل.
- قِيست A-05 بأعداد `SELECT` على SQLite in-memory، وقِيست A-06 بأعداد `SELECT` ومجموع أزمنة استعلامات SQL على SQLite in-memory وبيانات اصطناعية. لا تمثل هذه القياسات زمن استجابة الصفحة أو حمل الإنتاج.

### إعادة تصنيف النتائج A-01 إلى A-13

| النتيجة | الحالة الحالية | سبب الحكم الحالي |
|---|---|---|
| A-01 | **Resolved** | التسجيل يمرر `role=user` صراحةً، والقيمة الافتراضية في migration أصبحت `user`، واختبار التسجيل يفحص الدور. |
| A-02 | **Resolved** | مسارا التعديل محميان بـ`auth,admin`، و`edit/update` يفحصان مالك المشروع، والتحديث لا يعيّن `user_id`. توجد اختبارات Feature تغطي ذلك. |
| A-03 | **Resolved** | أزيل تعريف المسار المكرر وأُضيف `auth`؛ اختُبر تحويل الزائر ووصول المستخدم، وأظهر `route:list` middleware `Authenticate`. |
| A-04 | **Needs Validation** | توجد عمليات إدارية بربط موارد غير مقيّد بالمالك، لكن مدى عزل بيانات كل Admin يحتاج حسم سياسة المنتج. |
| A-05 | **Resolved** | انخفضت استعلامات `SELECT` لقائمة المسؤول من 7 إلى 3، ولقائمة My Tasks من 4 إلى 2 باستخدام eager loading؛ القياس على SQLite in-memory وبيانات اختبار. |
| A-06 | **Resolved** | eager loading لـ`teamProjects` خفّض `SELECT` من 5 إلى 2 ومجموع أزمنة استعلامات SQL من 0.76 ms إلى 0.26 ms؛ وبقيت الإحصاءات الوظيفية مطابقة. أضيف اختبار يمنع نمو عدد الاستعلامات مع زيادة المستخدمين. |
| A-07 | **Hardening** | القوائم والإحصاءات تُحمّل كمجموعات كاملة وتُعالج جزئيًا في الذاكرة؛ الأثر يتوقف على حجم البيانات. |
| A-08 | **Resolved** | `down()` يزيل المفتاح الأجنبي والعمود، واجتاز اختبار rollback وإعادة التطبيق على SQLite in-memory. لم يُختبر محرك غير SQLite. |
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
- **الاختبارات:** اختباران و13 assertion في `TaskListEagerLoadingTest.php`، بما فيها التأكد من تحميل العلاقات. تشغيل كامل سابق لـPHPUnit: **35 tests، 97 assertions، 0 failures**؛ أحدث تشغيل ومدة التنفيذ موثقان أدناه.
- **حدود القياس:** بيانات الاختبار محلية ومؤقتة؛ لم تُستخدم قاعدة إنتاج ولم يُقَس زمن الاستجابة.

#### A-06 — تحميل `teamProjects` لكل مستخدم أثناء حساب الإحصاء (Resolved)

- **الخطورة والحالة الحالية:** Medium — **Resolved**؛ كان N+1 موجودًا قبل الإصلاح.
- **الموقع:** [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L21)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L22)، [`AdminCreatedUserController.php`](../app/Http/Controllers/AdminCreatedUserController.php#L27)، [`User.php`](../app/Models/User.php#L52).
- **السبب الأصلي:** كانت `createdUsers` تُحمّل أولًا، ثم يُطلب `teamProjects` كسولًا لكل مستخدم لحساب عدّادات الارتباط.
- **الإصلاح الحالي:** يحمّل المتحكم العلاقة قبل الحلقة باستخدام `createdUsers()->with('teamProjects')->get()`، ثم يستعمل الحلقة العلاقة المحملة.
- **After:** قياس على SQLite in-memory وبيانات اصطناعية:

  | Metric | Before | After |
  |---|---:|---:|
  | SELECT queries | 5 | 2 |
  | Total SQL Query Time | 0.76 ms | 0.26 ms |
  | Users with projects | 3 | 3 |
  | Users without projects | 1 | 1 |

- انخفض عدد الاستعلامات 60%، وانخفض مجموع أزمنة استعلامات SQL نحو 65.8%. بقيت نتائج أعداد المستخدمين ذوي المشاريع وبدونها متطابقة.
- لا تدخل مدة تنفيذ Controller في المقارنة؛ تأثر قياس التشغيل الأول بوقت الإقلاع البارد لـLaravel. لا تمثل أزمنة SQL زمن استجابة الصفحة.

#### A-08 — سجل تاريخي قبل الإصلاح: `down()` لا يعكس إضافة `created_by`

- **الخطورة والتصنيف وقت إعادة التدقيق السابقة:** Medium — **Open / Confirmed**؛ كان هذا هو الحكم قبل إصلاح rollback. الحالة الحالية Resolved كما في ملخص إعادة التصنيف أعلاه.
- **الملف والأسطر:** [`2026_08_18_010315_add_created_by_to_tasks_table.php`](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php#L16)، [`2026_08_18_010315_add_created_by_to_tasks_table.php`](../database/migrations/2026_08_18_010315_add_created_by_to_tasks_table.php#L26).
- **السبب والدليل التاريخي:** `up()` يضيف عمود `created_by` ومفتاحه الأجنبي؛ كان جسم `down()` عند السطر 28 فارغًا قبل الإصلاح.
- **الأثر قبل الإصلاح:** rollback لهذا الترحيل لم يكن يعيد مخطط `tasks` إلى الحالة السابقة، وكان قد يعطل مسار التراجع وإعادة التطبيق.
- **الإصلاح والتحقق الحاليان:** يزيل `down()` القيد على المحركات غير SQLite ثم العمود؛ على SQLite يتجاوز إسقاط المفتاح المنفصل ويحذف العمود. اجتاز اختبار rollback وإعادة التطبيق على SQLite in-memory. لم يُختبر محرك غير SQLite.

### نتائج تحتاج إلى حسم أو تحقق إضافي

#### A-04 — عمليات إدارية لا تربط المورد بمالك النطاق

- **الخطورة والتصنيف الحاليان:** High — **Needs Validation** لأن سياسة صلاحيات Admin متعددة الحسابات لم تُحسم؛ غياب القيود في هذه الدوال مثبت من الشيفرة. كان التصنيف في سجل التدقيق الأولي Medium؛ هذا اختلاف في تقدير الخطورة بين المرحلتين، مع بقاء الحاجة إلى حسم السياسة نفسها.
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

**A-12 — Low — Partially Resolved:** يوجد الآن [`ProjectAuthorizationTest.php`](../tests/Feature/ProjectAuthorizationTest.php#L14) بخمس حالات تغطي ضيفًا، مستخدمًا غير مسؤول، مسؤولًا يعدّل مشروعه، محاولة تعديل مشروع مسؤول آخر، وعدم تغيير المالك. كما يتحقق [`RegistrationTest.php`](../tests/Feature/Auth/RegistrationTest.php#L20) من دور `user` بعد التسجيل، وتختبر [`TaskListEagerLoadingTest.php`](../tests/Feature/TaskListEagerLoadingTest.php) و[`AdminCreatedUserEagerLoadingTest.php`](../tests/Feature/AdminCreatedUserEagerLoadingTest.php) تحميل العلاقات وعدم نمو عدد الاستعلامات مع زيادة المستخدمين. ما زالت التغطية ناقصة: لا توجد اختبارات Feature لـCRUD المهام وملكيتها، إنشاء/حذف المشاريع، إسناد وإلغاء إسناد أعضاء المشاريع، أو حدود نطاق Admin في إدارة المستخدمين. نجاح مجموعة الاختبارات لا يغطي هذه المسارات غير المختبرة.

### نتائج False Positive / لم تثبت كمشكلة

- **CORS wildcard — False Positive ضمن المسارات الحالية:** `allowed_origins` مضبوط على `*` لكن `supports_credentials=false`، والمسار الظاهر في `routes/api.php` محمي بـ`auth:sanctum`. لم يظهر مسار API حساس غير محمي يثبت أثرًا.
- **XSS في القوالب المفحوصة — لم تثبت:** مخرجات بيانات القوالب المقروءة تستخدم `{{ ... }}` المهربة. استخدام `{!! $attributes->merge(...) !!}` في مكوّن `text-input` يخرج `ComponentAttributeBag` من Laravel، وليس دليلًا بحد ذاته على طباعة محتوى مستخدم خام.
- **A-01 وA-02 في التقرير التاريخي:** ليستا False Positive؛ كانتا مشكلتين في الحالة السابقة، وتظهران الآن محلولتين وفق الشيفرة والاختبارات الحالية.

### نتائج الاختبارات والتحقق الفعلي

**أحدث تشغيل كامل قبل مراجعة الجاهزية الحالية:** الأمر `php artisan test`، وكانت نتيجته الفعلية المقدمة:

- **النتيجة:** 35 tests passed
- **Assertions:** 97
- **Failures:** 0
- **المدة:** 25.49 seconds

**تشغيلات سابقة محفوظة كسجل تاريخي:**

- بعد تثبيت حزم npm وتشغيل `npm run build` وإنشاء `public/build/manifest.json`: 25 tests passed، 61 assertions، 0 failures، 2.71 seconds. لم يُعد تثبيت npm أو البناء عند تحديث التقرير.
- تشغيل PHPUnit سابق بعد إصلاح A-03: 33 tests، 84 assertions، 0 failures؛ والاختبارات المركزة 3 tests، 4 assertions.
- تشغيل سابق بـ`.\vendor\bin\phpunit.bat --do-not-cache-result`: `OK (30 tests, 80 assertions)`، 17.474 ثانية، 44.00 MB؛ أظهر PHPUnit 10.5.64 وPHP 8.3.0. كان `phpunit.xml` يضبط SQLite `:memory:`.
- تشغيل كامل سابق لـA-05: 35 tests، 97 assertions، 0 failures؛ لم تُسجل له مدة. لا تخلط هذه النتيجة السابقة بأحدث تشغيل موثق أعلاه ذي مدة 25.49 ثانية.

**تحديث التحقق من لوحة التحكم:** سجل التحقق الذي أُجري بعد إصلاح A-03 أظهر تعريفًا واحدًا لـ`GET|HEAD dashboard` مرتبطًا بـ`DashboardController@index` ووسيطَي `web` و`Authenticate`. النتيجة السابقة التي ذكرت ظهور `web` فقط كانت من حالة ما قبل الإصلاح، وليست حالة المسار الحالية. لا تُضاف `verified` لأن نموذج `User` لا يطبق `MustVerifyEmail`.

**أحدث تشغيل كامل ضمن مراجعة الجاهزية الحالية:** شُغّل `php artisan test` بعد إضافة اختبار A-06 ومعالجة rollback الخاص بـA-08. النتيجة الفعلية: **37 tests passed، 112 assertions، 0 failures، 19.03 seconds**. يضبط `phpunit.xml` بيئة الاختبار على SQLite in-memory. كما نجح التشغيل المركّز `php artisan test --filter='AdminCreatedUserEagerLoadingTest|CreatedByMigrationTest'`: **2 tests، 15 assertions، 0 failures**. هذه نتائج اختبار محلي وليست اختبار إنتاج أو إثبات تغطية شاملة.

### القيود وما لم يمكن التحقق منه

- لم أقرأ `.env` أو أسرار البيئة؛ لذلك لا يمكن تأكيد محرك قاعدة البيانات الفعلي أو إعداد `APP_DEBUG` والكوكيز في التشغيل. ملف `.env.example` يعرض قيمًا افتراضية منها `APP_DEBUG=true` و`DB_CONNECTION=mysql`؛ هذه ليست دليلًا على إعداد الإنتاج. يلزم التحقق من إعداد النشر، خصوصًا `APP_DEBUG=false` وفرض HTTPS على كوكي الجلسة.
- لا يمكن تأكيد سياسة تعدد مسؤولي النظام أو سياسة الاحتفاظ ببيانات المالك من الشيفرة وحدها؛ لذلك بقي A-04 وA-13 ضمن Needs Validation.
- قِيست أعداد استعلامات `SELECT` لـA-05، كما قيس عدد الاستعلامات ومجموع أزمنة استعلامات SQL لـA-06 باستخدام SQLite in-memory وبيانات اختبار/اصطناعية. لم يُقَس زمن استجابة الصفحة أو الأداء على الإنتاج، ولم تُشغّل اختبارات حمل؛ بقية تقديرات الأداء لا تمثل أرقامًا تشغيلية.
- نتيجة 35 tests و97 assertions و0 failures خلال 25.49 ثانية هي التشغيل الأحدث الموثق قبل مراجعة الجاهزية الحالية؛ أحدث تشغيل حالي هو 37 tests و112 assertions خلال 19.03 ثانية. لا يغطي نجاح PHPUnit كل النتائج؛ تبقى تغطية ملكية المهام، العضوية، ونطاق المسؤول ناقصة.
- لم تُعَد الاختبارات أو القياسات عند تحديث التقرير بتاريخ 2026-12-08؛ أعيد تشغيل الاختبارات لاحقًا في مراجعة الجاهزية الحالية كما هو موثق أعلاه. الاختبار الجديد لـA-08 يستخدم SQLite in-memory فقط، ولم يتحقق من rollback على محرك آخر. أُصلحت A-01 وA-02 وA-03 وA-05 وA-06 في مراحل سابقة، كما أُضيف الآن اختبار A-06 واكتمل rollback الخاص بـA-08.
