// Help chatbot on every page. It runs entirely in the browser: answers come from the
// bilingual help list below, and a serial number typed in the chat runs the same public
// lookup as the home page (api/verify-serial.php). No outside AI service, no personal data.
(function () {
  'use strict';

  if (!window.Api || document.getElementById('chatbot')) return;

  const pageArabic = document.documentElement.lang === 'ar';
  const base = window.BASE_URL || '';
  const href = (path) => base + path;

  // Who is viewing. Signed-in users get extra answers about their own devices, reports or
  // cases. This only chooses which answers to offer: every API checks the role again.
  const meta = (name) => (document.querySelector('meta[name="' + name + '"]') || {}).content || '';
  const ROLE = meta('viewer-role') || 'guest';
  const FIRST_NAME = meta('viewer-name');
  const GROUPS = {
    guest: [],
    registered_user: ['signed', 'owner'],
    shop_owner: ['signed', 'owner', 'shop'],
    case_officer: ['signed', 'staff'],
    admin: ['signed', 'staff', 'admin']
  }[ROLE] || [];
  const signedIn = GROUPS.includes('signed');
  const allowed = (topic) => !topic.roles || topic.roles.some((group) => GROUPS.includes(group));

  // ---- Interface text (follows the page language) -----------------------------------
  const UI = {
    en: {
      open: 'Help chat', openLabel: 'Open the help chat', title: 'CheckSerialNum assistant',
      subtitle: 'Answers in Arabic or English', close: 'Close chat', placeholder: 'Type a question or a serial…',
      send: 'Send', typing: 'Typing…', suggested: 'Suggested questions',
      hello: 'Hi! Ask me how the platform works, or type a serial number or IMEI and I will check it for you.',
      checking: 'Checking {serial}…', lookupFailed: 'I could not check that serial right now. Please try again in a minute.',
      tooFast: 'Too many checks in a short time. Please wait a minute and try again.',
      helloOwner: 'Hi {name}! You are signed in, so besides general help I can show your own devices and the progress of your theft reports.',
      helloOfficer: 'Hi {name}! You are signed in as a case officer. Ask me for a summary of open cases, or how to assign, update, blacklist or export.',
      helloAdmin: 'Hi {name}! You are signed in as an admin. Ask me for a platform summary, or how to invite staff, reset passwords or manage users.'
    },
    ar: {
      open: 'المساعدة', openLabel: 'افتح محادثة المساعدة', title: 'مساعد CheckSerialNum',
      subtitle: 'يجيب بالعربية أو الإنجليزية', close: 'إغلاق المحادثة', placeholder: 'اكتب سؤالك أو رقمًا تسلسليًا…',
      send: 'إرسال', typing: 'يكتب…', suggested: 'أسئلة مقترحة',
      hello: 'مرحبًا! اسألني عن طريقة استخدام المنصة، أو اكتب الرقم التسلسلي أو رقم IMEI وسأفحصه لك.',
      checking: 'جارٍ فحص {serial}…', lookupFailed: 'تعذّر فحص هذا الرقم الآن. حاول مرة أخرى بعد دقيقة.',
      tooFast: 'عدد كبير من عمليات الفحص في وقت قصير. انتظر دقيقة ثم حاول مرة أخرى.',
      helloOwner: 'أهلًا {name}! أنت مسجّل الدخول، لذا يمكنني إضافةً إلى المساعدة العامة أن أعرض أجهزتك ومتابعة بلاغات السرقة الخاصة بك.',
      helloOfficer: 'أهلًا {name}! أنت مسجّل الدخول كمسؤول قضايا. اطلب مني ملخص القضايا المفتوحة، أو اسألني عن الإسناد والتحديث والقائمة السوداء والتصدير.',
      helloAdmin: 'أهلًا {name}! أنت مسجّل الدخول كمشرف نظام. اطلب مني ملخص المنصة، أو اسألني عن دعوة الموظفين وإعادة تعيين كلمات المرور وإدارة المستخدمين.'
    }
  };
  const ui = (key) => UI[pageArabic ? 'ar' : 'en'][key];

  // ---- Help answers -----------------------------------------------------------------
  // keys: lower-case English words/phrases and normalised Arabic words that point to the answer.
  const LINKS = {
    home: { en: 'Check a serial', ar: 'افحص رقمًا', path: '/' },
    register: { en: 'Create an account', ar: 'إنشاء حساب', path: '/register.php' },
    account: { en: 'Your devices', ar: 'أجهزتك', path: '/account.php' },
    signin: { en: 'Sign in', ar: 'تسجيل الدخول', path: '/signin.php' },
    forgot: { en: 'Forgot password', ar: 'نسيت كلمة المرور', path: '/forgot.php' },
    contact: { en: 'Contact us', ar: 'تواصل معنا', path: '/contact' },
    privacy: { en: 'Privacy notice', ar: 'إشعار الخصوصية', path: '/privacy' },
    terms: { en: 'Terms of use', ar: 'شروط الاستخدام', path: '/terms' },
    queue: { en: 'Case queue', ar: 'قائمة القضايا', path: '/officer/' },
    audit: { en: 'Audit log', ar: 'سجل التدقيق', path: '/officer/audit.php' },
    admin: { en: 'Administration', ar: 'الإدارة', path: '/admin/' }
  };

  // Case statuses as the officer sets them, and what each means for the owner.
  const CASE = {
    'Under Investigation': {
      en: ['Under investigation', 'The report is filed and waiting for a case officer. Lookups show the serial as Under review.'],
      ar: ['قيد التحقيق', 'تم تقديم البلاغ وهو بانتظار مسؤول قضايا. يظهر الرقم في الفحص «قيد المراجعة».']
    },
    'Assigned': {
      en: ['Assigned', 'A case officer has taken the case. Lookups now show the serial as Stolen.'],
      ar: ['مُسندة', 'تولّى مسؤول قضايا البلاغ، ويظهر الرقم الآن في الفحص «مسروق».']
    },
    'Awaiting Evidence': {
      en: ['Awaiting evidence', 'The officer needs more information, such as the police report. The serial stays Stolen.'],
      ar: ['بانتظار الأدلة', 'يحتاج المسؤول إلى معلومات إضافية مثل بلاغ الشرطة، ويبقى الرقم «مسروق».']
    },
    'Recovered': {
      en: ['Recovered', 'The device was returned. The case is closed and the serial is Clear again.'],
      ar: ['تمت الاستعادة', 'أُعيد الجهاز وأُغلقت القضية، وعاد الرقم «سليم».']
    },
    'Flagged - Closed': {
      en: ['Flagged - closed', 'The case is closed but the device stays on the blacklist as Under review.'],
      ar: ['مُعلَّمة - مغلقة', 'أُغلقت القضية لكن الجهاز يبقى في القائمة السوداء «قيد المراجعة».']
    }
  };
  const caseName = (status, lang) => (CASE[status] ? CASE[status][lang][0] : status);

  // ---- Answers built from the signed-in user's own data ------------------------------
  // Each returns { text, items } and uses an existing API that checks the role itself.
  const LIVE = {
    async myDevices(lang) {
      const { devices } = await window.Api.get('devices');
      if (!devices.length) {
        return { text: lang === 'ar' ? 'لم تسجّل أي جهاز بعد. أضف جهازك الأول من صفحة «أجهزتك» في لوحة التحكم.' : 'You have not registered any devices yet. Add your first one in Your devices on your Dashboard.' };
      }
      return {
        text: lang === 'ar' ? (devices.length === 1 ? 'لديك جهاز واحد مسجّل:' : `لديك ${devices.length} من الأجهزة المسجّلة:`) : `You have ${devices.length} registered device${devices.length === 1 ? '' : 's'}:`,
        items: devices.map((d) => {
          const status = (STATUS[d.status] || STATUS.not_found)[lang][0];
          return [d.model, d.serial_number, status + (d.open_report ? ' (' + d.open_report + ')' : '')].join(' · ');
        })
      };
    },
    async myReports(lang) {
      const { reports } = await window.Api.get('reports');
      if (!reports.length) {
        return { text: lang === 'ar' ? 'ليس لديك أي بلاغات سرقة.' : 'You have no theft reports.' };
      }
      const latest = reports[0];
      const meaning = CASE[latest.case_status] ? CASE[latest.case_status][lang][1] : '';
      return {
        text: lang === 'ar' ? (reports.length === 1 ? 'لديك بلاغ سرقة واحد:' : `لديك ${reports.length} من بلاغات السرقة:`) : `You have ${reports.length} theft report${reports.length === 1 ? '' : 's'}:`,
        items: reports.map((r) => [r.report_code, r.model, caseName(r.case_status, lang)].join(' · ')),
        after: (lang === 'ar' ? `آخر بلاغ (${latest.report_code}): ` : `Latest (${latest.report_code}): `) + meaning
      };
    },
    async staffSummary(lang) {
      const { counts } = await window.Api.get('officer-dashboard');
      const ar = lang === 'ar';
      const items = ar
        ? [`القضايا المفتوحة: ${counts.open}`, `غير المسندة: ${counts.unassigned}`, `المسندة إليك: ${counts.mine}`,
           `بانتظار الأدلة: ${counts.awaiting}`, `المستعادة خلال 30 يومًا: ${counts.recovered_30d}`,
           `الأجهزة في القائمة السوداء: ${counts.blacklisted}`, `فحوصات مسروق أو قيد المراجعة خلال 24 ساعة: ${counts.hits_24h}`]
        : [`Open cases: ${counts.open}`, `Unassigned: ${counts.unassigned}`, `Assigned to you: ${counts.mine}`,
           `Awaiting evidence: ${counts.awaiting}`, `Recovered in the last 30 days: ${counts.recovered_30d}`,
           `Blacklisted devices: ${counts.blacklisted}`, `Stolen or flagged lookups, 24 h: ${counts.hits_24h}`];
      if (ROLE === 'admin') {
        const { stats } = await window.Api.get('admin-users');
        items.push(...(ar
          ? [`المستخدمون: ${stats.users} (${stats.roles.registered_user} مالك جهاز، ${stats.roles.shop_owner} صاحب محل، ${stats.roles.case_officer} مسؤول قضايا، ${stats.roles.admin} مشرف نظام)`,
             `حسابات مقفلة أو موقوفة: ${stats.restricted}`, `الأجهزة المسجّلة: ${stats.devices}`, `عمليات الفحص خلال 24 ساعة: ${stats.lookups_24h}`]
          : [`Users: ${stats.users} (${stats.roles.registered_user} device owners, ${stats.roles.shop_owner} shop owners, ${stats.roles.case_officer} case officers, ${stats.roles.admin} admins)`,
             `Locked or suspended accounts: ${stats.restricted}`, `Registered devices: ${stats.devices}`, `Lookups, 24 h: ${stats.lookups_24h}`]));
      }
      const unassigned = counts.unassigned > 0
        ? (ar ? `هناك ${counts.unassigned} من البلاغات بانتظار من يتولاها.` : `${counts.unassigned} report${counts.unassigned === 1 ? ' is' : 's are'} waiting for an officer.`)
        : (ar ? 'لا توجد بلاغات غير مسندة.' : 'No reports are waiting for an officer.');
      return { text: ar ? 'ملخص الآن:' : 'Right now:', items: items, after: unassigned };
    }
  };

  const TOPICS = [
    // ---- Signed-in device owners and shops ----
    {
      id: 'my_devices', roles: ['owner'], live: 'myDevices', links: ['account'],
      keys: ['my devices', 'my device', 'show my devices', 'list my devices', 'how many devices', 'my phones', 'my laptop', 'اجهزتي', 'جهازي', 'اعرض اجهزتي', 'كم جهاز']
    },
    {
      id: 'my_reports', roles: ['owner'], live: 'myReports', links: ['account'],
      keys: ['my report', 'my reports', 'status of my report', 'report status', 'my case', 'case progress', 'any update', 'what happened to my report', 'بلاغي', 'بلاغاتي', 'حاله البلاغ', 'حاله بلاغي', 'وين وصل', 'متابعه البلاغ']
    },
    {
      id: 'case_statuses',
      keys: ['case status', 'case statuses', 'under investigation', 'assigned', 'awaiting evidence', 'recovered', 'flagged closed', 'flagged - closed', 'قيد التحقيق', 'مسنده', 'بانتظار الادله', 'تمت الاستعاده', 'معلمه مغلقه', 'حالات القضيه', 'حالات البلاغ'],
      en: 'A theft report moves through these case statuses: Under investigation (filed, waiting for an officer; lookups show Under review) → Assigned (an officer took it; lookups show Stolen) → Awaiting evidence (the officer needs more information; still Stolen) → Recovered (device returned; serial is Clear again) or Flagged - closed (closed but kept on the blacklist).',
      ar: 'يمر بلاغ السرقة بهذه الحالات: قيد التحقيق (تم تقديمه وينتظر مسؤولًا، ويظهر الرقم «قيد المراجعة») ← مُسندة (تولّاه مسؤول، ويظهر «مسروق») ← بانتظار الأدلة (يحتاج المسؤول معلومات إضافية، ويبقى «مسروق») ← تمت الاستعادة (أُعيد الجهاز وعاد «سليم») أو مُعلَّمة - مغلقة (أُغلقت القضية مع إبقاء الجهاز في القائمة السوداء).'
    },
    {
      id: 'found_it', roles: ['owner'], links: ['contact'],
      keys: ['found it', 'found my', 'got it back', 'got my phone back', 'returned', 'cancel report', 'cancel my report', 'withdraw', 'لقيت', 'وجدت', 'رجع', 'استرجعت', 'الغاء البلاغ', 'الغي البلاغ'],
      en: 'Good news! Only a case officer can close a report, so tell the team through the Contact page and mention your report code. When the officer sets the case to Recovered, the serial shows as Clear again.',
      ar: 'خبر جميل! إغلاق البلاغ يتم من مسؤول القضايا فقط، لذا تواصل مع الفريق من صفحة «تواصل معنا» واذكر رمز البلاغ. وعندما يغيّر المسؤول الحالة إلى «تمت الاستعادة» يعود الرقم «سليم».'
    },
    {
      id: 'my_receipt', roles: ['owner'], links: ['account'],
      keys: ['my receipt', 'view receipt', 'see receipt', 'open receipt', 'فاتورتي', 'اعرض الفاتوره', 'افتح الفاتوره'],
      en: 'In Your devices on your Dashboard, press View next to a device to open its purchase receipt in a popup. Case officers can see it too when they work on a report about that device.',
      ar: 'في «أجهزتك» في لوحة التحكم اضغط «عرض» بجانب الجهاز لتفتح فاتورة الشراء في نافذة منبثقة. ويمكن لمسؤول القضايا الاطلاع عليها عند متابعة بلاغ يخص الجهاز.'
    },
    {
      id: 'my_cr', roles: ['shop'], links: ['contact'],
      keys: ['my cr', 'cr document', 'commercial registration', 'سجلي التجاري', 'السجل التجاري'],
      en: 'Your Commercial Registration was uploaded when you created your shop account. Admins use it to check shop accounts. To replace it, contact the team.',
      ar: 'رُفع سجلك التجاري عند إنشاء حساب المحل، ويستخدمه مسؤولو النظام للتحقق من حسابات المحلات. ولاستبداله تواصل مع الفريق.'
    },
    // ---- Case officers and admins ----
    {
      id: 'staff_summary', roles: ['staff'], live: 'staffSummary', links: ['queue'],
      keys: ['summary', 'overview', 'stats', 'statistics', 'dashboard', 'open cases', 'my cases', 'how many cases', 'queue', 'platform summary', 'ملخص', 'نظره عامه', 'احصائيات', 'القضايا المفتوحه', 'قضاياي', 'كم قضيه']
    },
    {
      id: 'assign', roles: ['staff'], links: ['queue'],
      keys: ['assign', 'take a case', 'take the case', 'take over', 'pick up', 'اسناد', 'اسند', 'استلم', 'استلام', 'اتولى'],
      en: 'In the Case queue, press Assign to me on a report. Or open the case and choose Take over this case. Assigning a self-filed report is what turns the serial from Under review to Stolen.',
      ar: 'في «قائمة القضايا» اضغط «أسندها إليّ» على البلاغ، أو افتح القضية واختر «تولَّ هذه القضية». وإسناد البلاغ هو ما يحوّل الرقم من «قيد المراجعة» إلى «مسروق».'
    },
    {
      id: 'update_case', roles: ['staff'], links: ['queue'],
      keys: ['update case', 'change status', 'close case', 'close a case', 'mark recovered', 'set recovered', 'تحديث القضيه', 'تغيير الحاله', 'اغلاق القضيه', 'اغلق القضيه'],
      en: 'Open the case, choose the Case status and press Save. Recovered clears the device. Flagged - closed keeps it on the blacklist. Any open status marks it stolen. Every change is saved in the case history and the audit log.',
      ar: 'افتح القضية واختر «حالة القضية» ثم اضغط «حفظ». «تمت الاستعادة» تجعل الجهاز سليمًا، و«مُعلَّمة - مغلقة» تبقيه في القائمة السوداء، وأي حالة مفتوحة تجعله مسروقًا. وكل تغيير يُحفظ في سجل القضية وسجل التدقيق.'
    },
    {
      id: 'blacklist', roles: ['staff'], links: ['queue'],
      keys: ['blacklist', 'flag a device', 'unflag', 'clear a device', 'device status', 'القائمه السوداء', 'حظر', 'حاله الجهاز'],
      en: 'Use Device blacklist on the case queue page: search by serial and change the device status. A device with an open theft report cannot be cleared until its case is closed.',
      ar: 'استخدم «القائمة السوداء للأجهزة» في صفحة قائمة القضايا: ابحث بالرقم التسلسلي وغيّر حالة الجهاز. ولا يمكن جعل جهاز عليه بلاغ مفتوح «سليم» حتى تُغلق قضيته.'
    },
    {
      id: 'export', roles: ['staff'], links: ['queue'],
      keys: ['export', 'csv', 'excel', 'download', 'monthly report', 'month report', 'تصدير', 'اكسل', 'تحميل', 'تقرير شهري', 'التقرير الشهري'],
      en: 'On the case queue, Download CSV saves the list with your current filters. For a monthly report, pick the month and press Download month: it includes every case filed that month, in any status. Both open in Excel with Arabic intact.',
      ar: 'في قائمة القضايا يحفظ زر «تنزيل CSV» القائمة بحسب عوامل التصفية الحالية. وللتقرير الشهري اختر الشهر واضغط «تنزيل الشهر»، ويشمل كل القضايا المقدّمة في ذلك الشهر بأي حالة. ويفتح الملفان في Excel مع الحفاظ على العربية.'
    },
    {
      id: 'audit', roles: ['staff'], links: ['audit'],
      keys: ['audit', 'audit log', 'log', 'who checked', 'history', 'activity', 'سجل التدقيق', 'من فحص', 'السجل', 'النشاط'],
      en: 'The Audit log shows every serial check (who, when, result and IP address) and every case change. Admins also see admin activity: role and status changes, staff invites and reset links. Tap a serial to see every check of it.',
      ar: 'يعرض «سجل التدقيق» كل عمليات فحص الأرقام (من ومتى والنتيجة وعنوان IP) وكل تغييرات القضايا. ويرى مسؤولو النظام أيضًا نشاط الإدارة: تغييرات الأدوار والحالات ودعوات الموظفين وروابط إعادة التعيين. اضغط على رقم لترى كل عمليات فحصه.'
    },
    // ---- Admins ----
    {
      id: 'invite', roles: ['admin'], links: ['admin'],
      keys: ['invite', 'new officer', 'add officer', 'add a case officer', 'add admin', 'new staff', 'create staff', 'staff account', 'دعوه', 'ادعو', 'اضافه موظف', 'مسؤول قضايا جديد', 'حساب موظف'],
      en: 'On the Administration page, use Invite a case officer or admin and press Create invite link. The link works once, for 48 hours; send it to the person directly. You can also create the account yourself with a temporary password.',
      ar: 'في صفحة «الإدارة» استخدم «دعوة مسؤول قضايا أو مشرف نظام» واضغط «إنشاء رابط الدعوة». يعمل الرابط مرة واحدة خلال 48 ساعة، فأرسله للشخص مباشرة. ويمكنك أيضًا إنشاء الحساب بنفسك بكلمة مرور مؤقتة.'
    },
    {
      id: 'reset', roles: ['admin'], links: ['admin'],
      keys: ['reset', 'reset link', 'reset password', "user's password", 'user password', 'forgot their password', 'اعاده تعيين', 'رابط اعاده', 'كلمه مرور مستخدم'],
      en: 'Find the user in Users and create a Password reset link. It works once, for 24 hours, and signs the user out of every old session. Send it to them directly; it is shown only once.',
      ar: 'ابحث عن المستخدم في «المستخدمون» وأنشئ «رابط إعادة تعيين كلمة المرور». يعمل مرة واحدة خلال 24 ساعة ويُخرج المستخدم من كل الجلسات السابقة. أرسله له مباشرة، فهو يظهر مرة واحدة فقط.'
    },
    {
      id: 'manage_users', roles: ['admin'], links: ['admin'],
      keys: ['suspend', 'block user', 'reactivate', 'unlock', 'locked user', 'change role', 'role', 'user status', 'ايقاف', 'تعليق', 'فك القفل', 'مقفل', 'تغيير الدور', 'الصلاحيه', 'تفعيل'],
      en: 'In Users, change the Role or Status and press Save. Suspending signs the user out at once. Saving a user as Active also clears their failed sign-ins, which lifts a temporary lock.',
      ar: 'في «المستخدمون» غيّر «الدور» أو «الحالة» واضغط «حفظ». الإيقاف يُخرج المستخدم فورًا، وحفظ المستخدم «نشطًا» يمسح محاولات الدخول الفاشلة فيرفع القفل المؤقت.'
    },
    // ---- Everyone ----
    {
      id: 'check',
      keys: ['check', 'verify', 'lookup', 'look up', 'search', 'how do i check', 'is it stolen', 'فحص', 'افحص', 'تحقق', 'اتحقق', 'اعرف', 'كشف'],
      en: 'Type the serial number or IMEI in the box on the home page and press Check. You do not need an account. You will see Clear, Stolen, Under review or Not found, with the report date and region when there is one. You can also type the serial right here in the chat.',
      ar: 'اكتب الرقم التسلسلي أو رقم IMEI في المربع بالصفحة الرئيسية واضغط «افحص». لا تحتاج إلى حساب. ستظهر لك النتيجة: سليم أو مسروق أو قيد المراجعة أو غير مسجّل، مع تاريخ البلاغ والمنطقة إن وُجد بلاغ. ويمكنك أيضًا كتابة الرقم هنا في المحادثة.',
      links: ['home']
    },
    {
      id: 'find',
      keys: ['imei', 'where', 'find', '*#06#', 'settings', 'label', 'box', 'اين', 'وين', 'اجد', 'القى', 'ايمي', 'الايمي'],
      en: 'Phones: dial *#06# to show the IMEI, or open Settings → General → About (iPhone) or Settings → About phone (Android). Laptops and tablets: look at the label under the device, on the original box, or in Settings → About. Use letters and digits only, 8 to 20 characters.',
      ar: 'الجوال: اطلب ‎*#06#‎ ليظهر رقم IMEI، أو افتح الإعدادات ← عام ← حول (آيفون) أو الإعدادات ← حول الهاتف (أندرويد). الحاسوب واللوحي: انظر إلى الملصق أسفل الجهاز أو على العلبة الأصلية أو في الإعدادات ← حول. استخدم حروفًا وأرقامًا فقط من 8 إلى 20 خانة.'
    },
    {
      id: 'stolen',
      keys: ['stolen', 'what does stolen', 'red', 'مسروق', 'معنى مسروق'],
      en: 'Stolen means the owner reported a theft and a case officer has taken the case. Do not buy the device. If you have information about it, contact the police or the case officer on the report.',
      ar: '«مسروق» يعني أن المالك أبلغ عن سرقته وتولّى مسؤول القضايا البلاغ. لا تشترِ هذا الجهاز. وإن كانت لديك معلومات عنه فتواصل مع الشرطة أو مع مسؤول القضية.'
    },
    {
      id: 'clear',
      keys: ['clear', 'clean', 'safe', 'green', 'سليم', 'نظيف'],
      en: 'Clear means the device is registered to a verified owner and has no open theft report. Before you pay, still ask the seller for proof of purchase.',
      ar: '«سليم» يعني أن الجهاز مسجّل باسم مالك موثّق ولا يوجد عليه بلاغ سرقة مفتوح. ومع ذلك اطلب من البائع إثبات الشراء قبل الدفع.'
    },
    {
      id: 'flagged',
      keys: ['flagged', 'under review', 'review', 'orange', 'pending', 'مراجعه', 'قيد المراجعه', 'مشبوه'],
      en: 'Under review (flagged) means a theft report was filed and a case officer is checking it. Wait until the review is closed before buying the device.',
      ar: '«قيد المراجعة» يعني أن هناك بلاغ سرقة يراجعه مسؤول القضايا الآن. انتظر حتى تُغلق المراجعة قبل شراء الجهاز.'
    },
    {
      id: 'not_found',
      keys: ['not found', 'not registered', 'unknown', 'no record', 'غير مسجل', 'غير موجود', 'لا يوجد'],
      en: 'Not found means no device with this serial is registered on CheckSerialNum. That does not prove the device is clean, so ask the seller for proof of purchase.',
      ar: '«غير مسجّل» يعني أنه لا يوجد جهاز بهذا الرقم في CheckSerialNum. وهذا لا يثبت أن الجهاز سليم، لذا اطلب من البائع إثبات الشراء.'
    },
    {
      id: 'statuses',
      keys: ['status', 'statuses', 'result', 'results', 'mean', 'meaning', 'حاله', 'الحالات', 'النتيجه', 'معنى', 'يعني'],
      en: 'There are four results. Clear: registered owner, no open report. Stolen: reported and taken by a case officer, do not buy. Under review: a report is being checked, wait. Not found: not registered here, ask for proof of purchase.',
      ar: 'هناك أربع نتائج: سليم: مالك مسجّل ولا بلاغ مفتوح. مسروق: عليه بلاغ تولّاه مسؤول القضايا، لا تشترِه. قيد المراجعة: بلاغ قيد الفحص، انتظر. غير مسجّل: غير موجود لدينا، اطلب إثبات الشراء.'
    },
    {
      id: 'account',
      keys: ['account', 'sign up', 'signup', 'create account', 'register account', 'join', 'national id', 'iqama', 'حساب', 'انشاء حساب', 'تسجيل حساب', 'هويه', 'اقامه', 'سجل'],
      en: 'Choose Create account, then enter your full name, National ID or Iqama, mobile number and a password. Shop owners also upload their Commercial Registration (CR) as a PDF or JPG.',
      ar: 'اختر «إنشاء حساب» ثم أدخل اسمك الكامل ورقم الهوية الوطنية أو الإقامة ورقم الجوال وكلمة مرور. وأصحاب المحلات يرفعون أيضًا السجل التجاري بصيغة PDF أو JPG.',
      links: ['register']
    },
    {
      id: 'device',
      keys: ['register a device', 'register device', 'add device', 'add a device', 'new device', 'receipt', 'invoice', 'proof', 'تسجيل جهاز', 'سجل جهاز', 'اسجل جهاز', 'اضافه جهاز', 'اضيف جهاز', 'فاتوره', 'اثبات'],
      en: 'Open Your devices on your Dashboard (sign in first). Enter the device type, brand, model and serial number, and upload the purchase receipt (PDF or JPG, up to 5 MB) as proof of ownership.',
      ar: 'افتح «أجهزتك» في لوحة التحكم (بعد تسجيل الدخول)، ثم أدخل نوع الجهاز والعلامة التجارية والطراز والرقم التسلسلي، وارفع فاتورة الشراء (PDF أو JPG حتى 5 ميجابايت) لإثبات الملكية.',
      links: ['account']
    },
    {
      id: 'report',
      keys: ['report', 'theft', 'stole', 'lost', 'my phone was', 'was stolen', 'robbed', 'بلاغ', 'ابلغ', 'سرقه', 'انسرق', 'سرق', 'ضاع', 'فقدت', 'مفقود'],
      en: 'First report the theft to the police. Then open Your devices on your Dashboard (sign in first) and choose Report stolen on the device. Add the theft date, region and details. The serial shows as Under review at once, and as Stolen when a case officer takes the case.',
      ar: 'أبلغ الشرطة أولًا. ثم افتح «أجهزتك» في لوحة التحكم (بعد تسجيل الدخول) واختر «الإبلاغ عن سرقة» للجهاز، وأضف تاريخ السرقة والمنطقة والتفاصيل. يظهر الرقم «قيد المراجعة» فورًا، ثم «مسروق» عندما يتولّى مسؤول القضايا البلاغ.',
      links: ['account']
    },
    {
      id: 'shop',
      keys: ['shop', 'store', 'business', 'commercial registration', ' cr ', 'cr document', 'seller account', 'محل', 'متجر', 'سجل تجاري', 'السجل التجاري', 'تاجر'],
      en: 'Shops create a shop owner account and upload their Commercial Registration (CR). They can then register the devices they sell and check every serial before buying used stock.',
      ar: 'تنشئ المحلات حساب «صاحب محل» وترفع السجل التجاري، ثم تسجّل الأجهزة التي تبيعها وتفحص كل رقم تسلسلي قبل شراء أي جهاز مستعمل.',
      links: ['register']
    },
    {
      id: 'buy',
      keys: ['buy', 'buying', 'used', 'second hand', 'seller', 'before i pay', 'شراء', 'اشتري', 'مستعمل', 'البائع', 'بائع'],
      en: 'Before you pay: check the serial here, make sure it matches the device and its box, and ask the seller for the original receipt. Do not buy if the result is Stolen or Under review.',
      ar: 'قبل الدفع: افحص الرقم هنا، وتأكد أنه يطابق الجهاز والعلبة، واطلب من البائع الفاتورة الأصلية. لا تشترِ إذا كانت النتيجة «مسروق» أو «قيد المراجعة».',
      links: ['home']
    },
    {
      id: 'privacy',
      keys: ['privacy', 'personal', 'data', 'owner name', 'who owns', 'pdpl', 'خصوصيه', 'بيانات', 'بياناتي', 'اسم المالك', 'من المالك'],
      en: 'A lookup shows only public facts: the device, report date, region and reference. It never shows the owner\'s name or number. Your data is handled under the Saudi PDPL.',
      ar: 'يعرض الفحص معلومات عامة فقط: الجهاز وتاريخ البلاغ والمنطقة والمرجع، ولا يعرض اسم المالك أو رقمه أبدًا. وتُعالج بياناتك وفق نظام حماية البيانات الشخصية السعودي.',
      links: ['privacy']
    },
    {
      id: 'password',
      keys: ['password', 'sign in', 'signin', 'log in', 'login', 'forgot', 'locked', 'كلمه المرور', 'كلمه السر', 'الدخول', 'دخول', 'نسيت'],
      en: 'Sign in with your mobile number and password. If you forgot your password, use Forgot password: an admin sends you a reset link that works once within 24 hours.',
      ar: 'سجّل الدخول برقم الجوال وكلمة المرور. وإن نسيت كلمة المرور فاختر «نسيت كلمة المرور»، وسيرسل لك المسؤول رابطًا لإعادة التعيين يعمل مرة واحدة خلال 24 ساعة.',
      links: ['signin', 'forgot']
    },
    {
      id: 'contact',
      keys: ['contact', 'support', 'help me', 'phone number', 'email', 'police', 'تواصل', 'دعم', 'الشرطه', 'مسؤول', 'ايميل'],
      en: 'You can reach the CheckSerialNum team from the Contact page. For a theft, always contact the police first.',
      ar: 'يمكنك التواصل مع فريق CheckSerialNum من صفحة «تواصل معنا». وفي حالة السرقة تواصل مع الشرطة أولًا.',
      links: ['contact']
    },
    {
      id: 'language',
      keys: ['language', 'arabic', 'english', 'عربي', 'انجليزي', 'اللغه'],
      en: 'Use the العربية / English switch at the top of every page. If you are signed in, your choice is saved to your account.',
      ar: 'استخدم مفتاح «العربية / English» أعلى كل صفحة. وإن كنت مسجّل الدخول فسيُحفظ اختيارك في حسابك.'
    },
    {
      id: 'thanks',
      keys: ['thanks', 'thank you', 'thx', 'شكرا', 'يعطيك العافيه', 'مشكور'],
      en: 'You are welcome! Ask me anything else, or type a serial to check it.',
      ar: 'العفو! اسألني عن أي شيء آخر، أو اكتب رقمًا تسلسليًا لأفحصه.'
    },
    {
      id: 'hello',
      keys: ['hi', 'hello', 'hey', 'salam', 'مرحبا', 'السلام', 'هلا', 'اهلا'],
      en: 'Hello! How can I help? You can pick a question below or type a serial number.',
      ar: 'أهلًا بك! كيف أساعدك؟ اختر سؤالًا من الأسئلة أدناه أو اكتب رقمًا تسلسليًا.'
    }
  ];

  const FALLBACK = {
    en: 'I am not sure about that one. I can explain how to check a serial, what each result means, how to register an account or a device, and how to report a theft. You can also type a serial number to check it.',
    ar: 'لم أفهم سؤالك تمامًا. يمكنني شرح طريقة فحص الرقم التسلسلي، ومعنى كل نتيجة، وطريقة إنشاء حساب أو تسجيل جهاز، وطريقة الإبلاغ عن سرقة. ويمكنك أيضًا كتابة رقم تسلسلي لأفحصه.'
  };

  // Suggested questions for each kind of visitor: [English, Arabic, topic id].
  const SUGGESTIONS = {
    guest: [['How do I check a serial?', 'كيف أفحص رقمًا تسلسليًا؟', 'check'], ['What does Stolen mean?', 'ماذا تعني «مسروق»؟', 'stolen'],
      ['Where do I find the IMEI?', 'أين أجد رقم IMEI؟', 'find'], ['How do I register a device?', 'كيف أسجّل جهازي؟', 'device'],
      ['How do I report a theft?', 'كيف أبلغ عن سرقة؟', 'report']],
    owner: [['Show my devices', 'اعرض أجهزتي', 'my_devices'], ['What is the status of my report?', 'ما حالة بلاغي؟', 'my_reports'],
      ['What do the case statuses mean?', 'ماذا تعني حالات القضية؟', 'case_statuses'], ['How do I report a theft?', 'كيف أبلغ عن سرقة؟', 'report'],
      ['I found my device', 'وجدت جهازي', 'found_it'], ['How do I check a serial?', 'كيف أفحص رقمًا تسلسليًا؟', 'check']],
    case_officer: [['Summary of open cases', 'ملخص القضايا المفتوحة', 'staff_summary'], ['How do I assign a case?', 'كيف أتولى قضية؟', 'assign'],
      ['How do I close a case?', 'كيف أغلق قضية؟', 'update_case'], ['How do I export a monthly report?', 'كيف أصدّر التقرير الشهري؟', 'export'],
      ['Who checked a serial?', 'من فحص رقمًا معيّنًا؟', 'audit']],
    admin: [['Platform summary', 'ملخص المنصة', 'staff_summary'], ['How do I invite a case officer?', 'كيف أدعو مسؤول قضايا؟', 'invite'],
      ["How do I reset a user's password?", 'كيف أعيد تعيين كلمة مرور مستخدم؟', 'reset'], ['How do I unlock or suspend a user?', 'كيف أفك قفل مستخدم أو أوقفه؟', 'manage_users'],
      ['How do I export a monthly report?', 'كيف أصدّر التقرير الشهري؟', 'export']]
  };
  const mySuggestions = SUGGESTIONS[GROUPS.includes('owner') ? 'owner' : (SUGGESTIONS[ROLE] ? ROLE : 'guest')];

  const LOCKED = {
    guest: {
      en: 'That is part of the signed-in dashboard. Sign in and ask me again: I will answer with your own devices, reports or cases.',
      ar: 'هذا جزء من لوحة التحكم بعد تسجيل الدخول. سجّل الدخول واسألني مرة أخرى، وسأجيبك ببيانات أجهزتك أو بلاغاتك أو قضاياك.'
    },
    staff: {
      en: 'That part of the platform is only for case officers and admins, so it is not available on your account.',
      ar: 'هذا الجزء من المنصة مخصّص لمسؤولي القضايا ومشرفي النظام فقط، لذا لا يتوفر في حسابك.'
    },
    admin: {
      en: 'That is only available to admins. Ask an admin on your team to do it.',
      ar: 'هذا متاح لمشرفي النظام فقط. اطلب من أحد مشرفي النظام في فريقك القيام به.'
    },
    owner: {
      en: 'That is for device owner and shop accounts. Staff accounts do not have their own devices or theft reports.',
      ar: 'هذا مخصّص لحسابات ملاك الأجهزة والمحلات، فحسابات الموظفين لا تملك أجهزة أو بلاغات سرقة خاصة بها.'
    }
  };
  const lockedFor = (topic) => (!signedIn ? 'guest' : topic.roles.includes('staff') ? 'staff' : topic.roles.includes('admin') ? 'admin' : 'owner');
  const LOAD_FAILED = {
    en: 'I could not load that right now. Please try again in a minute.',
    ar: 'تعذّر تحميل ذلك الآن. حاول مرة أخرى بعد دقيقة.'
  };
  const SESSION_ENDED = {
    en: 'Your session has ended. Sign in again to see this.',
    ar: 'انتهت جلستك. سجّل الدخول مرة أخرى لعرض ذلك.'
  };

  const STATUS = {
    clear: {
      en: ['Clear', 'No open theft report. The device is registered to a verified owner. Still ask the seller for proof of purchase.'],
      ar: ['سليم', 'لا يوجد بلاغ سرقة مفتوح، والجهاز مسجّل باسم مالك موثّق. ومع ذلك اطلب من البائع إثبات الشراء.']
    },
    stolen: {
      en: ['Stolen', 'This device has been reported stolen. Do not buy it.'],
      ar: ['مسروق', 'تم الإبلاغ عن سرقة هذا الجهاز. لا تشترِه.']
    },
    flagged: {
      en: ['Under review', 'A case officer is reviewing a report on this device. Wait until the review is closed before buying.'],
      ar: ['قيد المراجعة', 'يراجع مسؤول القضايا بلاغًا على هذا الجهاز. انتظر حتى تُغلق المراجعة قبل الشراء.']
    },
    not_found: {
      en: ['Not found', 'No device with this serial is registered. That does not prove it is clean; ask for proof of purchase.'],
      ar: ['غير مسجّل', 'لا يوجد جهاز مسجّل بهذا الرقم. وهذا لا يثبت أنه سليم، فاطلب إثبات الشراء.']
    }
  };

  // ---- Text helpers -----------------------------------------------------------------
  const ARABIC = /[؀-ۿ]/;

  function normalise(text) {
    return ' ' + text.toLowerCase()
      .replace(/[ً-ْـ]/g, '')      // harakat and tatweel
      .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
      .replace(/[؟?!.,،:;"'«»()]/g, ' ')
      .replace(/\s+/g, ' ') + ' ';
  }

  function findSerial(text) {
    const looksLikeSerial = (token) => /^[A-Z0-9]{8,20}$/.test(token) && (token.match(/[0-9]/g) || []).length >= 2;
    // A message that is only the serial, possibly typed in groups: "3567 8910 4523 871".
    if (/^[A-Za-z0-9\s-]+$/.test(text.trim())) {
      const compact = text.toUpperCase().replace(/[\s-]/g, '');
      if (looksLikeSerial(compact)) return compact;
    }
    // Otherwise a serial inside a sentence: "Is 356789104523871 safe to buy?"
    for (const part of text.toUpperCase().split(/\s+/)) {
      const token = part.replace(/[^A-Z0-9]/g, '');
      if (looksLikeSerial(token)) return token;
    }
    // Digit groups inside a sentence: "Is 3567 8910 4523 871 safe to buy?"
    const groups = text.toUpperCase().match(/[A-Z0-9]*[0-9][A-Z0-9]*(?:[\s-]+[A-Z0-9]*[0-9][A-Z0-9]*)+/g) || [];
    for (const group of groups) {
      const token = group.replace(/[\s-]/g, '');
      if (looksLikeSerial(token)) return token;
    }
    return null;
  }

  function bestTopic(text) {
    const hay = normalise(text);
    let best = null, bestScore = 0;
    for (const topic of TOPICS) {
      let score = 0;
      for (const key of topic.keys) {
        const k = normalise(key).trim();
        if (!k) continue;
        // Short Latin keys must match whole words; Arabic keys may be part of a word (e.g. وسرقة).
        const hit = ARABIC.test(k) ? hay.includes(k) : hay.includes(' ' + k + ' ') || (k.length > 4 && hay.includes(k));
        if (hit) score += k.split(' ').length + (k.length > 6 ? 1 : 0);
      }
      // On a tie, prefer the answer written for this user's role.
      if (score > 0 && topic.roles && allowed(topic)) score += 0.5;
      if (score > bestScore) { best = topic; bestScore = score; }
    }
    return best;
  }

  // ---- Building the widget ----------------------------------------------------------
  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  const root = el('div', 'chatbot');
  root.id = 'chatbot';

  const launcher = el('button', 'chatbot__launcher');
  launcher.type = 'button';
  launcher.setAttribute('aria-label', ui('openLabel'));
  launcher.setAttribute('aria-expanded', 'false');
  launcher.setAttribute('aria-controls', 'chatbot-panel');
  launcher.append(el('span', 'chatbot__launcher-icon'), el('span', 'chatbot__launcher-text', ui('open')));

  const panel = el('section', 'chatbot__panel');
  panel.id = 'chatbot-panel';
  panel.hidden = true;
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-labelledby', 'chatbot-title');

  const head = el('header', 'chatbot__head');
  const headText = el('div');
  const title = el('h2', 'chatbot__title', ui('title'));
  title.id = 'chatbot-title';
  const subtitle = el('p', 'chatbot__subtitle', ui('subtitle'));
  headText.append(title, subtitle);
  const closeButton = el('button', 'chatbot__close');
  closeButton.type = 'button';
  closeButton.setAttribute('aria-label', ui('close'));
  closeButton.textContent = '×';
  head.append(headText, closeButton);

  const log = el('div', 'chatbot__log');
  log.setAttribute('role', 'log');
  log.setAttribute('aria-live', 'polite');

  const form = el('form', 'chatbot__form');
  form.noValidate = true;
  const input = el('input', 'chatbot__input');
  input.type = 'text';
  input.name = 'message';
  input.maxLength = 300;
  input.autocomplete = 'off';
  input.dir = 'auto';
  input.placeholder = ui('placeholder');
  input.setAttribute('aria-label', ui('placeholder'));
  const sendButton = el('button', 'btn btn--dark btn--sm chatbot__send', ui('send'));
  sendButton.type = 'submit';
  form.append(input, sendButton);

  panel.append(head, log, form);
  root.append(panel, launcher);
  document.body.appendChild(root);

  // ---- Conversation -----------------------------------------------------------------
  function scrollDown() { log.scrollTop = log.scrollHeight; }

  function addMessage(who, text, lang) {
    const bubble = el('div', 'chatbot__msg chatbot__msg--' + who);
    if (lang) { bubble.lang = lang; bubble.dir = lang === 'ar' ? 'rtl' : 'ltr'; }
    if (text !== undefined) bubble.append(el('p', 'chatbot__text', text));
    log.appendChild(bubble);
    scrollDown();
    return bubble;
  }

  function addLinks(bubble, ids, lang) {
    if (!ids || !ids.length) return;
    const row = el('div', 'chatbot__links');
    for (const id of ids) {
      const link = LINKS[id];
      const a = el('a', 'chatbot__link', link[lang]);
      a.href = href(link.path);
      row.appendChild(a);
    }
    bubble.appendChild(row);
  }

  function addSuggestions(exclude) {
    const old = log.querySelector('.chatbot__chips');
    if (old) old.remove();
    const wrap = el('div', 'chatbot__chips');
    wrap.setAttribute('aria-label', ui('suggested'));
    for (const [en, ar, id] of mySuggestions) {
      if (id === exclude) continue;
      const label = pageArabic ? ar : en;
      const chip = el('button', 'chatbot__chip', label);
      chip.type = 'button';
      chip.addEventListener('click', () => handle(label, id));
      wrap.appendChild(chip);
    }
    log.appendChild(wrap);
    scrollDown();
  }

  function typing() {
    const bubble = addMessage('bot');
    bubble.classList.add('chatbot__msg--typing');
    bubble.setAttribute('aria-label', ui('typing'));
    bubble.append(el('span', 'chatbot__dot'), el('span', 'chatbot__dot'), el('span', 'chatbot__dot'));
    return bubble;
  }

  const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  async function lookup(serial, lang) {
    const dots = typing();
    try {
      const result = await window.Api.post('verify-serial', { serial: serial });
      dots.remove();
      const status = STATUS[result.status] ? result.status : 'not_found';
      const [label, advice] = STATUS[status][lang];
      const bubble = addMessage('bot', undefined, lang);
      const badge = el('span', 'badge badge--' + status + ' chatbot__badge', label);
      const serialLine = el('p', 'chatbot__serial', result.serial);
      serialLine.dir = 'ltr';
      bubble.append(badge, serialLine, el('p', 'chatbot__text', advice));
      const facts = [];
      // Region names are translated by the page's own strings, so only when the reply is in the page language.
      const tr = lang === (pageArabic ? 'ar' : 'en') && typeof window.t === 'function' ? window.t : (s) => s;
      if (result.device) facts.push(result.device.model);
      if (result.report) {
        facts.push(result.report.code);
        facts.push(tr(result.report.region));
        facts.push(result.report.theft_date);
      }
      if (facts.length) bubble.append(el('p', 'chatbot__facts', facts.join(' · ')));
      scrollDown();
    } catch (error) {
      dots.remove();
      const message = error && error.status === 429 ? UI[lang].tooFast : (error && error.status === 422 ? error.message : UI[lang].lookupFailed);
      addMessage('bot', message, lang);
    }
  }

  let busy = false;

  async function answer(topic, lang) {
    if (!topic) {
      addMessage('bot', FALLBACK[lang], lang);
      return;
    }
    if (!allowed(topic)) {
      const bubble = addMessage('bot', LOCKED[lockedFor(topic)][lang], lang);
      if (!signedIn) addLinks(bubble, ['signin'], lang);
      return;
    }
    if (!topic.live) {
      const bubble = addMessage('bot', topic[lang], lang);
      addLinks(bubble, topic.links, lang);
      return;
    }
    const dots = typing();
    try {
      const out = await LIVE[topic.live](lang);
      dots.remove();
      const bubble = addMessage('bot', out.text, lang);
      if (out.items) {
        const list = el('ul', 'chatbot__list');
        for (const item of out.items) list.appendChild(el('li', '', item));
        bubble.appendChild(list);
      }
      if (out.after) bubble.appendChild(el('p', 'chatbot__text chatbot__after', out.after));
      addLinks(bubble, topic.links, lang);
      scrollDown();
    } catch (error) {
      dots.remove();
      const ended = error && (error.status === 401 || error.status === 403);
      const bubble = addMessage('bot', ended ? SESSION_ENDED[lang] : LOAD_FAILED[lang], lang);
      if (ended) addLinks(bubble, ['signin'], lang);
    }
  }

  async function handle(raw, topicId) {
    const text = raw.trim();
    if (!text || busy) return;
    busy = true;
    sendButton.disabled = true;
    const chips = log.querySelector('.chatbot__chips');
    if (chips) chips.remove();

    const lang = ARABIC.test(text) ? 'ar' : (/[a-z]{3,}/i.test(text) ? 'en' : (pageArabic ? 'ar' : 'en'));
    addMessage('user', text);

    const serial = topicId ? null : findSerial(text);
    if (serial) {
      await lookup(serial, lang);
      addSuggestions();
    } else {
      const topic = topicId ? TOPICS.find((item) => item.id === topicId) : bestTopic(text);
      if (!topic || !topic.live) {
        const dots = typing();
        await wait(450);
        dots.remove();
      }
      await answer(topic, lang);
      addSuggestions(topic ? topic.id : undefined);
    }

    busy = false;
    sendButton.disabled = false;
  }

  let started = false;

  function open() {
    panel.hidden = false;
    root.classList.add('chatbot--open');
    launcher.setAttribute('aria-expanded', 'true');
    if (!started) {
      started = true;
      const greeting = GROUPS.includes('owner') ? 'helloOwner' : ROLE === 'case_officer' ? 'helloOfficer' : ROLE === 'admin' ? 'helloAdmin' : 'hello';
      addMessage('bot', ui(greeting).replace('{name}', FIRST_NAME || '').replace(' !', '!').replace(' !', '!'), pageArabic ? 'ar' : 'en');
      addSuggestions();
    }
    input.focus();
  }

  function close() {
    panel.hidden = true;
    root.classList.remove('chatbot--open');
    launcher.setAttribute('aria-expanded', 'false');
    launcher.focus();
  }

  launcher.addEventListener('click', () => (panel.hidden ? open() : close()));
  closeButton.addEventListener('click', close);
  panel.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const value = input.value;
    input.value = '';
    handle(value);
  });
})();
