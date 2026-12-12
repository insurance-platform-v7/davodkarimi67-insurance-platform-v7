# Insurance Platform --- V8 Implementation Tracker & Resume File

**نسخه سند:** 1.0\
**مبنای کار:** فایل اصلی «مستندات پروژه بیمه آنلاین»\
**وضعیت پروژه در شروع این Tracker:** V7 completed؛ V8 not started\
**هدف فعلی:** تکمیل نسخه اولیه (MVP) تا پایان راهنمای پروژه، در Local،
پیش از آماده‌سازی سرور و انتشار عمومی.

------------------------------------------------------------------------

## 1. قواعد ثابت اجرای پروژه

1.  فایل اصلی پروژه مرجع معماری و الزامات است. این Tracker فقط روش اجرای
    مرحله‌ای را مشخص می‌کند و جایگزین فایل اصلی نیست.
2.  پیش از هر تغییر، وضعیت فعلی Repository، فایل‌ها، تست‌ها و مستندات
    بررسی شود. مورد موجود و منطبق، دوباره ساخته نشود.
3.  هیچ تغییر معماری، جابه‌جایی ماژول، تغییر قرارداد API، تغییر Schema یا
    افزودن dependency بدون بررسی وابستگی‌ها و ثبت دلیل انجام نشود.
4.  ساختار فعلی پروژه حفظ شود: Multi-Tenant، Multi-Company، API-First،
    Modular Monolith، Microservice-Ready؛ لایه‌ها و مرزهای دامنه طبق
    اسناد قبلی.
5.  تغییرات باید با استانداردهای V7 سازگار باشند: Coding Standards،
    Repository Structure، Git Workflow، CI/CD، Code Review، DoD و
    Development Governance.
6.  در این مرحله محیط اجرا Local است. هیچ گامی نباید فرض کند سرور
    Production، دامنه عمومی، کاربر واقعی یا ترافیک عمومی وجود دارد.
7.  کارهای قابل پیاده‌سازی و اعتبارسنجی در Local انجام شوند. کارهایی که
    ذاتاً به Production، ارائه‌دهنده واقعی یا کاربر واقعی نیاز دارند، حذف
    نشوند؛ به‌عنوان `POST-MVP / BLOCKED` با علت و معیار خروج ثبت شوند.
8.  تا پایان Audit و طبق قواعد قبلی پروژه، commit/push/merge/deploy
    انجام نشود؛ مگر اینکه کاربر صریحاً اجازه دهد و گیت‌های مربوط PASS شده
    باشند.
9.  برای هر گام، شواهد لازم (خروجی فرمان، فایل تغییرکرده، تست یا سند)
    ثبت شود.
10. هیچ گامی صرفاً به دلیل ایجاد سند PASS نمی‌شود؛ معیار پذیرش همان گام
    باید بررسی شود.

## 2. وضعیت محیط و مرزبندی MVP

### Current Environment

-   توسعه و تست: Local
-   سرور Production: آماده نشده
-   کاربران واقعی: وجود ندارند
-   انتشار عمومی: انجام نشده
-   هدف: MVP قابل اجرا و قابل اعتبارسنجی در Local تا پایان راهنمای پروژه

### وضعیت کارها

-   `LOCAL-MVP`: اکنون انجام و تست شود.
-   `LOCAL-SIMULATION`: با Mock/Sandbox/fixture معتبر در Local شبیه‌سازی
    شود؛ مرز شبیه‌سازی مستند شود.
-   `POST-MVP`: فقط پس از آماده شدن سرور یا فراهم شدن نیاز بیرونی اجرا
    شود.
-   `BLOCKED`: مانع مشخص، مالک/اقدام رفع و شرط بازگشایی ثبت شود.
-   `N/A`: فقط با دلیل و تأیید مستند؛ از حذف بی‌دلیل موارد راهنما خودداری
    شود.

### Release Stages

`Local MVP → Internal Validation → Server Readiness → Controlled Beta/Pilot → Production → Hypercare → BAU`

این مسیر با چرخه Release در راهنما هماهنگ است؛ مرحله عمومی/Production
فعلاً اجرا نمی‌شود.

## 3. پروتکل اجرای هر گام

برای هر شناسه: 1. بررسی فایل‌ها/کد/پیکربندی موجود. 2. گزارش کوتاه: موجود،
ناقص، غایب، خارج از محدوده فعلی. 3. ارائه یک دستور/مجموعه دستور محدود و
هدفمند، ترجیحاً PowerShell یک‌پارچه در صورت نیاز. 4. انجام تغییرات حداقلی
و سازگار با معماری. 5. اجرای تست مرتبط و تست Regression متناسب. 6. بررسی
اثر روی Tenant Isolation، Auth/RBAC، Audit، API contracts، database
migrations، queues/events، logging/monitoring و CI در صورت مرتبط بودن.
7. ثبت خروجی و تعیین وضعیت. 8. فقط پس از PASS، گام بعدی آغاز شود.

### قالب گزارش وضعیت هر گام

``` text
STEP: V8.x-yy
STATUS: PASS | IN PROGRESS | BLOCKED | NOT STARTED | N/A
CURRENT STATE:
CHANGES MADE:
FILES:
VALIDATION:
EVIDENCE:
BLOCKER:
NEXT STEP:
```

### معیار PASS عمومی

-   معیار پذیرش همان گام برقرار باشد.
-   تست‌های مرتبط پاس شوند.
-   تغییر ناخواسته در معماری/قراردادها ایجاد نشده باشد.
-   مستندات و وضعیت Tracker به‌روز شده باشد.
-   هیچ Secret واقعی در فایل، خروجی یا Git ثبت نشده باشد.

------------------------------------------------------------------------

# 4. V8.0 --- Project Execution & Delivery Framework

هدف راهنما: تبدیل معماری و طراحی به برنامه اجرایی قابل کنترل، شفاف و
قابل اندازه‌گیری.

## V8.0.1 --- Baseline و وضعیت فعلی

-   [x] `V8.0-01` بررسی وضعیت واقعی پروژه پس از پایان V7؛ فقط read-only.
    -   خروجی: خلاصه ساختار Repository، وضعیت تست‌ها، CI، Docker/Local،
        مستندات موجود.
-   [x] `V8.0-02` تطبیق جریان‌های اصلی و ماژول‌ها با معماری مرجع.
    -   خروجی: موارد موجود/ناقص/مغایر؛ بدون refactor خودکار.
-   [x] `V8.0-03` بررسی اسناد فعلی Delivery، Sprint، Release،
    Governance، Risk، Budget و Operations.
    -   خروجی: فهرست اسناد موجود و شکاف‌ها.
-   [x] `V8.0-04` ثبت Known Blockers و موارد Post-MVP.
    -   شامل مانع شناخته‌شده Grafana image pull: Docker Hub 403 برای
        `grafana/grafana:13.3.1-distroless`؛ فعلاً فقط همین مورد مشخص
        به‌صورت blocker جداگانه حفظ شود.
-   [x] `V8.0-05` ثبت Baseline شروع V8 و آخرین تست/اعتبارسنجی معتبر.

## V8.0.2 --- Delivery Strategy و Phases

-   [x] `V8.0-06` تعریف روش تحویل Agile Scrum و ارتباط آن با اجرای فعلی
    تک‌نفره/Local؛ نقش‌های سازمانی را به مسئولیت‌های منطقی نگاشت کن، نه
    اینکه تیم فرضی ایجاد شود.
-   [x] `V8.0-07` ثبت چرخه Sprint و Release طبق راهنما: Sprint دو
    هفته‌ای؛ Release cadence طبق سند (چهار هفته/ماهانه؛ تناقض احتمالی در
    سند بررسی و ثبت شود، نه اینکه خودسرانه تغییر کند).
-   [x] `V8.0-08` تعریف Phase و خروجی هر Phase طبق راهنما:
    -   Foundation: 4--6 weeks
    -   Core Modules: 6--8 weeks
    -   Business Features: 8--12 weeks
    -   Production Readiness: 4 weeks
    -   Go-Live: 2--4 weeks
-   [x] `V8.0-09` برای هر Phase مشخص کن کدام بخش Local MVP است و کدام
    بخش به server/production وابسته است.
-   [x] `V8.0-10` ثبت وابستگی‌ها و Exit Criteria هر Phase.

## V8.0.3 --- Backlog، Sprint و Capacity

-   [x] `V8.0-11` تعریف Backlog hierarchy: Epic → Feature → Story →
    Task.
-   [x] `V8.0-12` تعریف Story fields: Business Value، Acceptance
    Criteria، Dependencies.
-   [x] `V8.0-13` تعریف Sprint Planning و اینکه هر Sprint شامل Features،
    Bug Fixes، Technical Debt و QA Tasks باشد.
-   [x] `V8.0-14` ثبت Capacity Allocation هدف: 70% Features، 20%
    Technical Improvements، 10% Support/Interruptions؛ برای توسعه تک‌نفره
    از آن به‌عنوان ظرفیت برنامه‌ریزی استفاده شود، نه الزام تیمی.
-   [x] `V8.0-15` تعریف Definition of Ready: Requirements Approved،
    Design Available، Acceptance Criteria Defined.
-   [x] `V8.0-16` تعریف Definition of Done: Code Complete، Tests Passed،
    Review Approved (در صورت تیم)، Documentation Updated.
-   [x] `V8.0-17` تعریف روش ثبت Planned/Delivered و carry-over.

## V8.0.4 --- Delivery Governance، Risk، Budget و Reporting

-   [x] `V8.0-18` تعریف مسئولیت‌های تحویل و escalation در مدل فعلی.
-   [x] `V8.0-19` تعریف Change Control برای تغییر Scope/Requirements.
-   [x] `V8.0-20` تعریف Release Governance و approval gates؛ در Local
    می‌تواند checklist/record باشد، approval عملیاتی Production تا زمان
    سرور Post-MVP است.
-   [x] `V8.0-21` تعریف Weekly Report: Sprint Progress، Risks، Blockers.
-   [x] `V8.0-22` تعریف Monthly Report: Budget، Roadmap، KPIs.
-   [x] `V8.0-23` تعریف Executive Dashboard: Progress، Budget، Risks،
    Quality؛ در MVP می‌تواند گزارش مستند یا dashboard محلی باشد.
-   [x] `V8.0-24` تعریف Escalation Path: Team Lead → Program Manager →
    Steering Committee؛ در مدل تک‌نفره ثبت تصمیم/مراجعه به کاربر به‌عنوان
    تصمیم‌گیر نهایی.
-   [x] `V8.0-25` تعریف Project Closure Criteria: Scope Delivered،
    Operational Handover، KPIs، Documentation.
-   [x] `V8.0-26` تعریف Retrospective و Lessons Learned پس از هر
    Release/Phase.

## V8.0.5 --- Delivery KPIs

-   [x] `V8.0-27` تعریف Sprint Predictability (Planned vs Delivered)،
    هدف \>85%.
-   [x] `V8.0-28` تعریف Deployment Frequency؛ هدف راهنما weekly، اما در
    Local به‌عنوان local build/test/deploy ثبت شود و Production deploy
    انجام نشود.
-   [x] `V8.0-29` تعریف Lead Time؛ هدف \<7 days.
-   [x] `V8.0-30` تعریف Change Failure Rate؛ هدف \<10%.
-   [x] `V8.0-31` تعریف Defect Escape Rate؛ هدف \<5%.
-   [x] `V8.0-32` مشخص کردن اینکه کدام KPI در نبود Production/کاربر
    واقعی قابل اندازه‌گیری است و کدام `POST-MVP` است.

**V8.0 Exit:** Delivery framework، backlog/sprint rules، DoR/DoD، KPI
definitions، reporting cadence و baseline موجود.

------------------------------------------------------------------------

# 5. V8.1 --- Release Planning & Roadmap Architecture

هدف راهنما: Releaseهای تدریجی، validated، کم‌ریسک و business-driven.

## V8.1.1 --- MVP Scope و Lifecycle

-   [x] `V8.1-01` بررسی قابلیت‌های موجود و تست‌شده برای MVP.
-   [x] `V8.1-02` تعریف MVP scope بر اساس business capabilities و وضعیت
    واقعی کد.
-   [x] `V8.1-03` تعریف MVP exclusions؛ مواردی که به
    سرور/کاربر/تأمین‌کننده واقعی وابسته‌اند مشخص شوند.
-   [x] `V8.1-04` تعریف MVP Exit Criteria: مسیرهای اصلی محلی، تست‌های
    مربوط، امنیت پایه، مستندات و عدم وجود blocker بحرانی.
-   [x] `V8.1-05` تعریف Beta stage و معیار ورود/خروج؛ فعلاً
    internal/local.
-   [x] `V8.1-06` تعریف Pilot stage و نیازهای محیط/کاربر؛ `POST-MVP`.
-   [x] `V8.1-07` تعریف Production Release و approval؛ `POST-MVP`.
-   [x] `V8.1-08` ثبت چرخه: MVP → Beta → Pilot → Production → Continuous
    Improvement.

## V8.1.2 --- Feature Prioritization

-   [x] `V8.1-09` تعریف اولویت Must Have.
-   [x] `V8.1-10` تعریف Should Have.
-   [x] `V8.1-11` تعریف Could Have.
-   [x] `V8.1-12` تعریف Won't Have.
-   [x] `V8.1-13` ثبت اولویت و دلیل هر قابلیت.
-   [x] `V8.1-14` ثبت traceability: Business Goal → Capability → Feature
    → Module → API → Test → Release.

## V8.1.3 --- Dependencies و Release Planning

-   [x] `V8.1-15` ثبت وابستگی‌های داخلی ماژول‌ها.
-   [x] `V8.1-16` ثبت وابستگی‌های External APIs، Vendors و Business
    Approvals.
-   [x] `V8.1-17` تعریف Release Train ماهانه طبق راهنما.
-   [x] `V8.1-18` تعریف Hotfix releases as needed.
-   [x] `V8.1-19` تعریف release branch pattern `release/x.y.z` و
    Semantic Versioning.
-   [x] `V8.1-20` بررسی تطابق این قواعد با Git Workflow موجود V7؛ تغییر
    branch strategy فقط با ثبت دلیل.

## V8.1.4 --- Release Governance

-   [x] `V8.1-21` تعریف Product Approval.
-   [x] `V8.1-22` تعریف QA Approval.
-   [x] `V8.1-23` تعریف Operations Approval.
-   [x] `V8.1-24` تعریف Go/No-Go قبل از Release.
-   [x] `V8.1-25` Release Checklist: Tests Passed، Security Scan Passed،
    Release Notes Ready، Rollback Plan Ready.
-   [x] `V8.1-26` Release Notes: New Features، Bug Fixes، Known Issues.
-   [x] `V8.1-27` تعریف Rollback Criteria: Critical Defects، Major Data
    Issues، Security Incidents.
-   [x] `V8.1-28` ثبت Rollback Window و روش؛ اجرای واقعی traffic switch
    فقط Post-MVP/Production.

## V8.1.5 --- Roadmap

-   [x] `V8.1-29` Short-term roadmap: 0--3 months.
-   [x] `V8.1-30` Mid-term roadmap: 3--6 months.
-   [x] `V8.1-31` Long-term roadmap: 6--12 months.
-   [x] `V8.1-32` Short-term deliverables: Foundation، Core Modules،
    MVP.
-   [x] `V8.1-33` Mid-term deliverables: Beta، Pilot، Advanced
    Reporting.
-   [x] `V8.1-34` Long-term deliverables: Analytics، Automation،
    Optimization.
-   [x] `V8.1-35` Monthly progress review و Quarterly reprioritization.
-   [x] `V8.1-36` Roadmap change فقط با Approved Change Request.
-   [x] `V8.1-37` KPI: Release Predictability \>85%، Release Success
    Rate \>95%；Adoption metrics تا وجود کاربران واقعی Post-MVP.

**V8.1 Exit:** MVP scope/exclusions، release stages، release checklist،
roadmap و dependencies مستند شده باشند.

------------------------------------------------------------------------

# 6. V8.2 --- Team Organization & Operating Model

هدف راهنما: ساختار مسئولیت‌ها، تصمیم‌گیری، همکاری، ارتباطات و حاکمیت.

## V8.2.1 --- Organization و Role Mapping

-   [x] `V8.2-01` بررسی مسئولیت‌های واقعی پروژه؛ نقش‌های سازمانی را به
    نقش/مسئولیت در پروژه فعلی نگاشت کن.
-   [x] `V8.2-02` تعریف Steering Committee responsibilities: Roadmap
    Approval، Budget Oversight، Risk Review؛ در حال حاضر به‌صورت
    governance model/document.
-   [x] `V8.2-03` تعریف Program Manager responsibilities: Execution
    Tracking، Dependency Management، Cross-Team Coordination.
-   [x] `V8.2-04` تعریف Product Owner/Business Analyst: Requirements،
    Prioritization، Acceptance، Business Alignment.
-   [x] `V8.2-05` تعریف Engineering responsibilities: architecture،
    implementation، code quality.
-   [x] `V8.2-06` تعریف QA responsibilities: test strategy، test
    evidence، defect tracking.
-   [x] `V8.2-07` تعریف Operations responsibilities: environment،
    deployment، monitoring، backup.
-   [x] `V8.2-08` تعریف Security Champion responsibilities.

## V8.2.2 --- RACI و Decision Framework

-   [x] `V8.2-09` ایجاد RACI برای Requirements.
-   [x] `V8.2-10` ایجاد RACI برای Architecture Decisions.
-   [x] `V8.2-11` ایجاد RACI برای Development/Code Review.
-   [x] `V8.2-12` ایجاد RACI برای QA/Acceptance.
-   [x] `V8.2-13` ایجاد RACI برای Release/Operations/Security.
-   [x] `V8.2-14` تعریف Decision Framework: چه تصمیمی در سطح feature،
    architecture، security، release گرفته می‌شود.
-   [x] `V8.2-15` تعریف Escalation Path و Conflict Resolution.

## V8.2.3 --- Operating Cadence

-   [x] `V8.2-16` Sprint Planning هر دو هفته.
-   [x] `V8.2-17` Daily Standup 15 دقیقه؛ در تک‌نفره به‌صورت daily
    self-review/log.
-   [x] `V8.2-18` Sprint Review.
-   [x] `V8.2-19` Retrospective.
-   [x] `V8.2-20` Architecture Review ماهانه یا هنگام تغییر معماری مهم.
-   [x] `V8.2-21` Technical Sessions هفتگی؛ در صورت نیاز به‌صورت
    یادداشت/مطالعه.
-   [x] `V8.2-22` تعریف Backlog Governance.
-   [x] `V8.2-23` تعریف Release Board و Change Board responsibilities.

## V8.2.4 --- Communication، Documentation و Scaling

-   [x] `V8.2-24` تعریف Communication Channels و decision records.
-   [x] `V8.2-25` تعیین Documentation Ownership برای هر سند.
-   [x] `V8.2-26` تعریف Knowledge Sharing و Knowledge Base.
-   [x] `V8.2-27` تعریف Incident Communication و operational escalation.
-   [x] `V8.2-28` ثبت Team KPIs: Product، Engineering، QA، Operations.
-   [x] `V8.2-29` ثبت Team Scaling Model.
-   [x] `V8.2-30` Recommended Initial Model را در سند نگه دار: 1 Product
    Squad، 1 DevOps Team، Shared Security Champion؛ در حال حاضر
    نقش‌ها/مسئولیت‌ها، نه استخدام/تشکیل تیم واقعی.

**V8.2 Exit:** Role mapping، RACI، decision/escalation، operating
cadence و documentation ownership مشخص باشند.

------------------------------------------------------------------------

# 7. V8.3 --- Risk Management & Project Governance Architecture

هدف راهنما: اجرای قابل کنترل، قابل پیش‌بینی و قابل هدایت؛ ثبت تصمیمات،
ریسک‌ها، وابستگی‌ها و گزارش‌ها.

## V8.3.1 --- Governance Layers & Bodies

-   [x] `V8.3-01` ثبت Governance Layers: Executive → Program → Project →
    Sprint.
-   [x] `V8.3-02` تعریف Executive Governance: Strategic Direction،
    Budget Approval، Major Risk Decisions.
-   [x] `V8.3-03` تعریف Steering Committee.
-   [x] `V8.3-04` تعریف Architecture Review Board.
-   [x] `V8.3-05` تعریف Release Board.
-   [x] `V8.3-06` تعریف Change Control Board.
-   [x] `V8.3-07` تعریف meeting frequency و responsibilities؛ Steering
    Committee طبق راهنما monthly.

## V8.3.2 --- Risk Framework و Register

-   [x] `V8.3-08` تعریف Risk Lifecycle: Identify → Assess → Mitigate →
    Monitor → Close.
-   [x] `V8.3-09` تعریف Risk Categories: Technical، Business،
    Operational، Security، Vendor، Regulatory.
-   [x] `V8.3-10` تعریف Impact scale.
-   [x] `V8.3-11` تعریف Probability scale.
-   [x] `V8.3-12` تعریف Risk Score = Impact × Probability.
-   [x] `V8.3-13` تعریف High Risk threshold \>=12 و escalation.
-   [x] `V8.3-14` ایجاد Risk Register با فیلدهای Risk، Impact،
    Probability، Owner، Mitigation، Review Date، Status.
-   [x] `V8.3-15` ثبت ریسک‌های واقعی پروژه، شامل Local/Production
    blockers.
-   [x] `V8.3-16` تعریف Risk Review cadence و closure criteria.

## V8.3.3 --- Dependency و Vendor Management

-   [x] `V8.3-17` ثبت Internal Dependencies.
-   [x] `V8.3-18` ثبت External APIs، Vendors، Business Approvals.
-   [x] `V8.3-19` تعیین owner، due date، status و mitigation برای هر
    dependency.
-   [x] `V8.3-20` تعریف Vendor categories و SLA review.
-   [x] `V8.3-21` مشخص کردن mock/sandbox vs live integration؛ live
    providerها تا Post-MVP.

## V8.3.4 --- Change، Decision Log و ADR

-   [x] `V8.3-22` تعریف Standard/Normal/Emergency Change.
-   [x] `V8.3-23` تعریف Change Request و approval process.
-   [x] `V8.3-24` ایجاد Decision Log با Date، Decision، Owner،
    Rationale، Impact.
-   [x] `V8.3-25` ایجاد/تکمیل ADR Repository طبق ساختار موجود.
-   [x] `V8.3-26` تعریف ADR trigger: تغییر architecture، schema
    contract، tenancy/security boundary، major dependency.

## V8.3.5 --- Reporting، Health و Governance KPIs

-   [x] `V8.3-27` تعریف Weekly Executive Report: Progress، Risks،
    Blockers.
-   [x] `V8.3-28` تعریف Monthly Executive Report: Budget، Roadmap،
    Quality، Risks.
-   [x] `V8.3-29` تعریف Project Health Dashboard: Schedule، Scope،
    Budget، Quality، Risks.
-   [x] `V8.3-30` تعریف Green/Amber/Red criteria.
-   [x] `V8.3-31` تعریف escalation: Amber = management attention؛ Red =
    executive intervention.
-   [x] `V8.3-32` ثبت Governance KPIs: Delivery Predictability \>85%،
    Release Success \>95%، Change Failure \<10%، Risk Resolution \>90%.
-   [x] `V8.3-33` تعریف Budget Variance threshold ±10%.
-   [x] `V8.3-34` تعریف Audit Readiness: Approvals، Changes، Risks،
    Decisions.
-   [x] `V8.3-35` تعریف Compliance Oversight: Security، Operations،
    Regulatory Requirements.
-   [x] `V8.3-36` ثبت Lessons Learned در پایان هر Phase.

**V8.3 Exit:** Risk Register، Dependency Register، Decision Log، ADR
process، reporting cadence و governance thresholds موجود باشند.

------------------------------------------------------------------------

# 8. V8.4 --- Budgeting, Cost Control & Financial Governance Architecture

هدف راهنما: مدیریت شفاف و قابل کنترل هزینه، سرمایه‌گذاری، پیش‌بینی و ROI.

## V8.4.1 --- Financial Governance و Budget Baseline

-   [x] `V8.4-01` بررسی هزینه‌های فعلی Local؛ تفکیک هزینه واقعی از هزینه
    فرضی Production.
-   [x] `V8.4-02` تعریف Executive Sponsor، Program Manager، Finance
    Controller responsibilities.
-   [x] `V8.4-03` تعریف Budget Categories: People، Infrastructure،
    Licensing، Operations.
-   [x] `V8.4-04` Infrastructure Budget: Cloud، Monitoring، Storage،
    Backups.
-   [x] `V8.4-05` Vendor Budget: SMS، Payment، Email، Security Tools.
-   [x] `V8.4-06` تعریف Cost Estimation Model و assumptions.
-   [x] `V8.4-07` ایجاد Budget Baseline؛ هزینه‌های فعلی Local و برآورد
    Post-MVP جدا ثبت شوند.
-   [x] `V8.4-08` تعریف Budget Revision Process.

## V8.4.2 --- Cost Tracking و Forecast

-   [x] `V8.4-09` تعریف Monthly Cost Tracking.
-   [x] `V8.4-10` تعریف Planned Budget، Actual Cost، Forecast.
-   [x] `V8.4-11` تعریف Cost Variance و threshold.
-   [x] `V8.4-12` تعریف Escalation threshold.
-   [x] `V8.4-13` تعریف Monthly Forecasting.
-   [x] `V8.4-14` ایجاد Financial Dashboard یا گزارش محلی برای Budget،
    Forecast، Variance.

## V8.4.3 --- EVM، TCO، ROI

-   [x] `V8.4-15` تعریف Planned Value (PV).
-   [x] `V8.4-16` تعریف Earned Value (EV).
-   [x] `V8.4-17` تعریف Actual Cost (AC).
-   [x] `V8.4-18` تعریف SPI و CPI.
-   [x] `V8.4-19` تعریف TCO با افق سه‌ساله.
-   [x] `V8.4-20` تعریف ROI Analysis و quarterly review.
-   [x] `V8.4-21` مشخص کردن اینکه ROI واقعی تا داشتن هزینه و درآمد/کاربر
    واقعی قابل تأیید نیست؛ مدل و فرض‌ها اکنون آماده شوند.

## V8.4.4 --- FinOps، Procurement، Risks و Financial KPIs

-   [x] `V8.4-22` تعریف FinOps principles.
-   [x] `V8.4-23` تعریف Cloud Cost Governance.
-   [x] `V8.4-24` تعریف Cost Allocation بر اساس Environment/Module/Team.
-   [x] `V8.4-25` تعریف Environment Cost Tracking: Development، Stage،
    Production.
-   [x] `V8.4-26` تعریف Cost Optimization: Right Sizing، Reserved
    Capacity، Auto Scaling؛ فقط در محیط مربوط اجرا شود.
-   [x] `V8.4-27` تعریف Procurement Governance و approval levels:
    Small/Project، Medium/Program، Large/Executive.
-   [x] `V8.4-28` تعریف Financial Risks: Budget Overrun، Vendor Price
    Increase، Scope Expansion.
-   [x] `V8.4-29` تعریف Contingency Reserve 10--15%.
-   [x] `V8.4-30` تعریف Audit Requirements: Approvals، Invoices،
    Contracts، Forecasts.
-   [x] `V8.4-31` تعریف Monthly Financial Reporting.
-   [x] `V8.4-32` تعریف Quarterly Reporting: ROI، TCO، Investment
    Review.
-   [x] `V8.4-33` ثبت Financial KPIs: Budget Variance \<10%، Forecast
    Accuracy \>90%، CPI \>=1، Positive ROI؛ موارد غیرقابل اندازه‌گیری
    اکنون به‌عنوان target/forecast باقی بمانند.

**V8.4 Exit:** Budget baseline، cost tracking، forecast، EVM/TCO/ROI
method، FinOps و financial reporting مستند باشند.

------------------------------------------------------------------------

# 9. V8.5 --- Operational Excellence & Service Management Architecture

هدف راهنما: عملیات، پشتیبانی و مدیریت سرویس پس از Production؛ در MVP،
طراحی و بخش قابل آزمون Local آماده شود.

## V8.5.1 --- Service Management Model

-   [x] `V8.5-01` بررسی Operations artifacts موجود از V7 و V6.9؛
    دوباره‌کاری نکن.
-   [x] `V8.5-02` تعریف ITIL 4 reference و Service Lifecycle: Design →
    Transition → Operate → Improve.
-   [x] `V8.5-03` تعریف Operational Objectives: Availability،
    Performance، Security، Supportability.
-   [x] `V8.5-04` تعیین Service Owner، Technical Owner، Operational
    Owner برای هر سرویس.
-   [x] `V8.5-05` ایجاد/تکمیل Service Catalog: Customer، Policy، Quote،
    Formula، Payment.
-   [x] `V8.5-06` برای هر سرویس purpose، dependency، health check، owner
    و support path ثبت شود.

## V8.5.2 --- Service Desk و Support

-   [x] `V8.5-07` تعریف Service Desk: Incident Intake، Request Handling،
    Escalation، Communication.
-   [x] `V8.5-08` تعریف L1: User Support، Basic Troubleshooting.
-   [x] `V8.5-09` تعریف L2: Application Support، Configuration Issues.
-   [x] `V8.5-10` تعریف L3: Engineering Team.
-   [x] `V8.5-11` تعریف L1 → L2 → L3 escalation.
-   [x] `V8.5-12` در Local یک نمونه Incident/Request workflow یا
    template قابل تست آماده شود؛ Service Desk واقعی Post-MVP.

## V8.5.3 --- Incident و Problem Management

-   [x] `V8.5-13` تعریف Incident Lifecycle: Detected → Logged → Assigned
    → Resolved → Closed.
-   [x] `V8.5-14` تعریف P1/P2/P3/P4 با اثر کسب‌وکار.
-   [x] `V8.5-15` ثبت Response Targets: P1 15m، P2 1h، P3 4h، P4 1
    business day.
-   [x] `V8.5-16` ثبت Resolution Targets: P1 4h، P2 8h، P3 3 days، P4 5
    days.
-   [x] `V8.5-17` تعریف Major Incident process: Incident Commander، War
    Room، Executive Updates.
-   [x] `V8.5-18` تعریف Post Incident Review برای P1/P2.
-   [x] `V8.5-19` تعریف Problem Workflow: Identify → Analyze → Fix →
    Verify.
-   [x] `V8.5-20` تعریف RCA با 5 Whys/Fishbone.
-   [x] `V8.5-21` ایجاد Known Error Database: Known Issues، Workarounds،
    Fix Status.
-   [x] `V8.5-22` در Local سناریوی incident و postmortem template را
    تمرین/اعتبارسنجی کن؛ زمان‌های SLA عملیاتی پس از Production سنجیده
    شوند.

## V8.5.4 --- Change Management و SLA/SLO

-   [x] `V8.5-23` تعریف Change Types: Standard، Normal، Emergency.
-   [x] `V8.5-24` تعریف Change Workflow: Request → Review → Approve →
    Implement → Validate.
-   [x] `V8.5-25` تعریف CAB برای Normal Changes و Emergency CAB برای
    Emergency Changes.
-   [x] `V8.5-26` تعریف SLA Availability target 99.9%.
-   [x] `V8.5-27` تعریف API Availability SLO 99.95%.
-   [x] `V8.5-28` تعریف API latency P95 \<500ms.
-   [x] `V8.5-29` تعریف Error Rate \<1%.
-   [x] `V8.5-30` تعریف Error Budget based on SLO.
-   [x] `V8.5-31` ایجاد روش اندازه‌گیری SLO در Local؛ availability واقعی
    production فقط پس از deployment.

## V8.5.5 --- Monitoring، Capacity و Availability

-   [ ] `V8.5-32` بررسی Monitoring Stack موجود؛ Prometheus،
    Alertmanager، Node Exporter، Grafana، Sentry و وضعیت هرکدام را فقط
    یک‌بار ثبت کن.
-   [x] `V8.5-33` تعریف Monitoring Domains: Infrastructure، Application،
    Business Metrics.
-   [x] `V8.5-34` تعریف Business Metrics: Policies Issued، Payments
    Processed، Quotes Generated.
-   [x] `V8.5-35` تعریف Capacity Management و هدف جلوگیری از Resource
    Exhaustion.
-   [x] `V8.5-36` تعریف Monthly Capacity Review.
-   [x] `V8.5-37` تعریف CPU، Memory، Storage، DB Connections metrics.
-   [x] `V8.5-38` تعریف Capacity Threshold طبق راهنما: \>70% → Scale
    Plan.
-   [x] `V8.5-39` تعریف Horizontal-first Scaling Strategy؛ اجرای scaling
    واقعی در Production.
-   [x] `V8.5-40` تعریف Availability Management؛ Multi-zone deployment
    به‌عنوان پیشنهاد Production، نه Local الزام.

## V8.5.6 --- Backup و Disaster Recovery

-   [x] `V8.5-41` بررسی Backup Strategy فعلی و scripts/config.
-   [x] `V8.5-42` تعریف Daily Backup.
-   [x] `V8.5-43` تعریف Encrypted Backup.
-   [x] `V8.5-44` تعریف Backup Verification.
-   [x] `V8.5-45` تعریف DR plan.
-   [x] `V8.5-46` ثبت RTO \<=4 hours و RPO \<=15 minutes.
-   [x] `V8.5-47` در Local یک backup/restore rehearsal امن انجام و شواهد
    ثبت شود؛ DR واقعی چندسروری Post-MVP.

## V8.5.7 --- CSI، Reporting و Knowledge

-   [x] `V8.5-48` تعریف CSI Cycle: Measure → Analyze → Improve →
    Validate.
-   [x] `V8.5-49` تعریف Improvement Sources: Incidents، Customer
    Feedback، Monitoring Data، Audits.
-   [x] `V8.5-50` تعریف Weekly Service Report: Incidents، Availability،
    Changes.
-   [x] `V8.5-51` تعریف Monthly Service Report: SLA، SLO، Capacity،
    Trends.
-   [x] `V8.5-52` تعریف Operational KPIs: Availability \>99.9%، MTTR
    \<2h، Change Success \>95%، Incident Reopen \<5%.
-   [x] `V8.5-53` ایجاد Knowledge Management Repository: Runbooks، FAQs،
    Troubleshooting Guides.
-   [x] `V8.5-54` تمام Runbooks را versioned کن.
-   [x] `V8.5-55` تعریف Phase 1 operational focus: Incident Management،
    SLA/SLO Monitoring، Service Desk، Capacity Reviews.
-   [x] `V8.5-56` ثبت On-Call model؛ فعلاً طراحی و مستند، on-call واقعی
    پس از Production.

**V8.5 Exit:** Service Catalog، support model، incident/problem/change
process، SLA/SLO definitions، monitoring plan، backup/DR plan و runbooks
آماده باشند.

------------------------------------------------------------------------

# 10. V8 Final Gate

-   [x] `V8-FINAL-01` V8.0 Exit Criteria PASS.
-   [x] `V8-FINAL-02` V8.1 Exit Criteria PASS.
-   [x] `V8-FINAL-03` V8.2 Exit Criteria PASS.
-   [x] `V8-FINAL-04` V8.3 Exit Criteria PASS.
-   [x] `V8-FINAL-05` V8.4 Exit Criteria PASS.
-   [x] `V8-FINAL-06` V8.5 Exit Criteria CLOSED BY EXCEPTION; Grafana remains incomplete and is transferred to POST-04. This is not a technical PASS.
-   [x] `V8-FINAL-07` Architecture and V1–V7 contracts reviewed with limitation; historical compatibility is not fully proven.
-   [x] `V8-FINAL-08` همه Blockerها و Post-MVP items با علت/شرط خروج ثبت
    شده‌اند.
-   [x] `V8-FINAL-09` Local MVP validation evidence ثبت شده است.
-   [x] `V8-FINAL-10` V8 result recorded: implementation completed with limitation; Grafana image access remains externally blocked.
-   [x] `V8-FINAL-11` V9 authorized to proceed after V8 closure by exception; Grafana remains in Post-MVP POST-04.

## 11. Post-MVP / Server & Public Launch Queue

این موارد در V8 حذف نمی‌شوند؛ پس از آماده‌سازی سرور و قبل از انتشار عمومی
اجرا می‌شوند: - \[ \] `POST-01` Server/hosting provisioning and
hardening. - \[ \] `POST-02` Production secrets and environment
configuration. - \[ \] `POST-03` Production database, migration
rehearsal and data validation. - \[ \] `POST-04` Production monitoring
stack; Grafana image blocker حل شود. - \[ \] `POST-05`
TLS/domain/ingress and secure public access. - \[ \] `POST-06`
Production backup/restore and DR verification. - \[ \] `POST-07`
Performance/security/load testing in target environment. - \[ \]
`POST-08` Beta/Pilot access and controlled user onboarding. - \[ \]
`POST-09` Go/No-Go approval, rollback readiness and launch. - \[ \]
`POST-10` 2--4 weeks Hypercare (guide) and transition to BAU.

## 12. Project Resume Snapshot

این بخش بعد از هر جلسه/گام به‌روزرسانی شود و برای ادامه گفتگو ارسال شود.

``` text
PROJECT: Insurance Platform
MASTER GUIDE: Existing project master guide
COMPLETED THROUGH: V8 CLOSED BY EXCEPTION; V8.5-32 transferred to POST-04
CURRENT VERSION: V9
CURRENT SECTION: V9 Planning
CURRENT STEP: Locate or define V9 guide and entry checklist
LAST PASSED STEP: V8.4 Exit Criteria
V8 STATUS: CLOSED BY EXCEPTION; Grafana remains an external Post-MVP blocker
ENVIRONMENT: Local only
SERVER: Not prepared
REAL USERS: None
PUBLIC LAUNCH: Not released
MVP GOAL: Complete local MVP before server/public launch
KNOWN BLOCKER: Official Grafana image grafana/grafana:13.3.1-distroless pull returns Docker Hub 403/RBAC. Keep the exact version; do not use an unapproved mirror.
COMMIT/PUSH/MERGE/DEPLOY: Hold until audits complete and explicit project gate allows
NEXT ACTION: Define V9 scope and entry checklist; retain Grafana image issue under POST-04.
```

### Resume instructions for next chat

When user sends this file and says "از گام ادامه بده": 1. Read the
Resume Snapshot. 2. Use the current step and last passed step; do not
restart V8. 3. Ask for the output/files needed for the current step
only. 4. Inspect before proposing changes. 5. Update the Snapshot after
each confirmed step. 6. Never mark a step PASS without evidence.
