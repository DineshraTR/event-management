<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Notice / රහස්‍යතා දැන්වීම — {{ config('app.name', 'Ceylon Wedding Company') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans Sinhala", sans-serif; line-height: 1.65; color: #1e293b; background: #f8fafc; margin: 0; padding: 24px 16px; }
        .wrap { max-width: 900px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; box-shadow: 0 2px 10px rgba(15, 23, 42, .05); }
        h1 { font-size: 1.65rem; margin: 0 0 6px; color: #0f172a; }
        h2 { font-size: 1.1rem; margin: 22px 0 8px; color: #0f172a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        p, li { font-size: .95rem; }
        .meta { color: #64748b; font-size: .88rem; margin-bottom: 18px; }
        .tabs { display: flex; gap: 8px; margin-bottom: 20px; }
        .tab { padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f1f5f9; cursor: pointer; font-weight: 600; font-size: .9rem; }
        .tab.active { background: #1e293b; color: #fff; border-color: #1e293b; }
        .panel { display: none; }
        .panel.active { display: block; }
        .note { background: #fefce8; border: 1px solid #fde047; border-radius: 8px; padding: 12px 14px; font-size: .9rem; margin-top: 16px; }
        a { color: #0369a1; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Privacy Notice / රහස්‍යතා දැන්වීම</h1>
    <p class="meta">
        Ceylon Wedding Company (CEYLON WEDS) · Policy Version: <strong>2026-12-27-v1</strong> · Issued under Section 11 &amp; Schedule V of the Personal Data Protection Act, No. 9 of 2022 (Sri Lanka)
    </p>

    <div class="tabs" role="tablist">
        <button type="button" class="tab active" onclick="showLang('en', this)">English</button>
        <button type="button" class="tab" onclick="showLang('si', this)">සිංහල (Sinhala)</button>
    </div>

    <!-- ENGLISH -->
    <div id="lang-en" class="panel active">
        <h2>1. Controller Identity &amp; Contact (Schedule V 1(a)-(b))</h2>
        <p><strong>Data Controller:</strong> Ceylon Wedding Company (CEYLON WEDS), Sri Lanka.<br>
        <strong>Privacy / Data Protection Contact (DPO):</strong> <em>[Insert designated DPO / Privacy Officer name, email, and postal address before publication]</em> · Phone: 0777524937.</p>

        <h2>2. Categories of Personal Data Collected (Schedule V 1(e))</h2>
        <ul>
            <li><strong>Customers:</strong> Name, phone number(s), email address, residential/company address, optional National Identity Card (NIC) number (encrypted at rest when collected), event booking details, quotations, orders, payment/cheque records, and SMS delivery logs.</li>
            <li><strong>Staff Users:</strong> Name, username, email, phone number, role, hashed password, and security audit/session logs (IP address and browser user-agent).</li>
            <li><strong>Children (under 16):</strong> Our services are contracted with adults (16+). We do not knowingly register minors under 16 as customers.</li>
        </ul>

        <h2>3. Purposes &amp; Legal Basis (Schedule V 1(c)-(d))</h2>
        <ul>
            <li><strong>Contract necessity (Schedule I(b)):</strong> Preparing quotations, managing event bookings, issuing invoices/receipts, and tracking payments and cheques.</li>
            <li><strong>Legal obligation (Schedule I(c)):</strong> Accounting, tax, and financial record-keeping required under Sri Lankan law.</li>
            <li><strong>Consent (Schedule I(a) &amp; Schedule III):</strong> Sending SMS updates via FitSMS and any optional promotional messages.</li>
            <li><strong>Legitimate interests (Schedule I(f)):</strong> Network and account security, fraud prevention, and internal audit logging (balanced against your rights).</li>
        </ul>

        <h2>4. Mandatory vs. Optional Data (Schedule V 1(l))</h2>
        <p>Your name and primary phone number are necessary to provide quotations, bookings, and billing. Optional fields (such as NIC unless required for cheque/credit verification, secondary phone, email, or marketing SMS consent) may be declined without affecting basic event enquiries.</p>

        <h2>5. Recipients &amp; Cross-Border Transfers (Schedule V 1(g)-(h))</h2>
        <ul>
            <li><strong>FitSMS (app.fitsms.lk):</strong> Receives customer phone numbers and transactional SMS text (quotation/order/receipt summaries) when SMS notifications are enabled.</li>
            <li><strong>Web Hosting &amp; Backup Provider:</strong> Stores application and database records. <em>[Insert hosting country/region and s.26 safeguard—adequacy decision, binding instrument, or explicit consent—if hosted outside Sri Lanka.]</em></li>
            <li>We do not sell personal data or share it with advertising networks.</li>
        </ul>

        <h2>6. Retention Period (Schedule V 1(i))</h2>
        <p>Financial, invoice, payment, and cheque records are kept for the statutory tax/accounting retention period under Sri Lankan law. Inactive customer profiles without active legal obligations, SMS logs, and security audit logs are retained only for the documented operational period and then securely erased or irreversibly anonymised.</p>

        <h2>7. Your Rights Under the PDPA (Schedule V 1(f), (j)-(k))</h2>
        <ul>
            <li><strong>Right of Access (s.13):</strong> Request confirmation and a copy of your personal data.</li>
            <li><strong>Right to Withdraw Consent / Object (s.14):</strong> Withdraw SMS/marketing consent at any time (without affecting prior lawful processing) or request that processing based on legitimate interests stop.</li>
            <li><strong>Right to Rectification (s.15):</strong> Request correction or completion of inaccurate personal data.</li>
            <li><strong>Right to Erasure (s.16):</strong> Request erasure or anonymisation where processing is unlawful, consent is withdrawn, or required by law.</li>
            <li><strong>Automated Decisions (s.18, Schedule V 1(m)):</strong> We do not make solely automated decisions that produce irreversible and continuous legal effects on you.</li>
            <li><strong>How to Exercise Rights:</strong> Submit a written request (email, letter, or in person) to our Privacy Contact above. We will respond in writing within <strong>21 working days</strong> (s.17).</li>
            <li><strong>Right to Appeal / Complain:</strong> If you are dissatisfied with our response or a refusal, you have the right to appeal or complain to the <strong>Data Protection Authority of Sri Lanka</strong> (s.19).</li>
        </ul>
    </div>

    <!-- SINHALA -->
    <div id="lang-si" class="panel">
        <h2>1. දත්ත පාලකයාගේ විස්තර සහ සම්බන්ධතා (V වන උපලේඛනය 1(a)-(b))</h2>
        <p><strong>දත්ත පාලකයා:</strong> Ceylon Wedding Company (CEYLON WEDS), ශ්‍රී ලංකාව.<br>
        <strong>දත්ත ආරක්ෂණ නිලධාරියා / පෞද්ගලිකත්ව සම්බන්ධතා (DPO):</strong> <em>[ප්‍රකාශයට පත් කිරීමට පෙර DPO / වගකිවයුතු නිලධාරියාගේ නම, විද්‍යුත් තැපෑල සහ ලිපිනය මෙහි ඇතුළත් කරන්න]</em> · දුරකථන: 0777524937.</p>

        <h2>2. රැස් කරනු ලබන පුද්ගලික දත්ත වර්ග (V වන උපලේඛනය 1(e))</h2>
        <ul>
            <li><strong>පාරිභෝගිකයින්:</strong> නම, දුරකථන අංක, විද්‍යුත් තැපැල් ලිපිනය, ලිපිනය, විකල්ප ජාතික හැඳුනුම්පත් අංකය (NIC — රැස් කළ විට සංකේතනය කර ගබඩා කෙරේ), උත්සව වෙන්කරවා ගැනීම්, උපුටා දැක්වීම්, ඇණවුම්, ගෙවීම්/චෙක්පත් වාර්තා සහ SMS ලොග්.</li>
            <li><strong>කාර්ය මණ්ඩලය:</strong> නම, පරිශීලක නාමය, විද්‍යුත් තැපෑල, දුරකථන අංකය, භූමිකාව සහ ආරක්ෂක විගණන ලොග් (IP ලිපිනය සහ බ්‍රවුසර තොරතුරු).</li>
            <li><strong>ළමුන් (වයස අවුරුදු 16 ට අඩු):</strong> අපගේ සේවාවන් වැඩිහිටියන් (16+) සඳහා වන අතර අවුරුදු 16 ට අඩු ළමුන් පාරිභෝගිකයින් ලෙස ලියාපදිංචි නොකෙරේ.</li>
        </ul>

        <h2>3. අරමුණු සහ නීතිමය පදනම (V වන උපලේඛනය 1(c)-(d))</h2>
        <ul>
            <li><strong>ගිවිසුම් අවශ්‍යතාව (I වන උපලේඛනය (b)):</strong> උපුටා දැක්වීම්, උත්සව වෙන්කරවා ගැනීම්, ඉන්වොයිසි සහ ගෙවීම්/චෙක්පත් කළමනාකරණය.</li>
            <li><strong>නීතිමය බැඳීම (I වන උපලේඛනය (c)):</strong> ශ්‍රී ලංකාවේ බදු සහ ගිණුම්කරණ නීති යටතේ වාර්තා තබා ගැනීම.</li>
            <li><strong>කැමැත්ත (I වන උපලේඛනය (a) සහ III වන උපලේඛනය):</strong> FitSMS හරහා SMS දැනුම්දීම් සහ විකල්ප ප්‍රවර්ධන පණිවුඩ යැවීම.</li>
            <li><strong>නීත්‍යානුකූල අවශ්‍යතා (I වන උපලේඛනය (f)):</strong> පද්ධති ආරක්ෂාව, වංචා වැළැක්වීම සහ අභ්‍යන්තර විගණනය.</li>
        </ul>

        <h2>4. අනිවාර්ය සහ විකල්ප දත්ත (V වන උපලේඛනය 1(l))</h2>
        <p>උපුටා දැක්වීම් සහ උත්සව වෙන්කරවා ගැනීම් සඳහා ඔබගේ නම සහ ප්‍රධාන දුරකථන අංකය අවශ්‍ය වේ. NIC (චෙක්පත්/ණය සඳහා අවශ්‍ය නොවන විට), අමතර දුරකථන අංකය, විද්‍යුත් තැපෑල සහ ප්‍රවර්ධන SMS කැමැත්ත විකල්ප වේ.</p>

        <h2>5. දත්ත ලබන්නන් සහ දේශසීමා හරහා දත්ත මාරු කිරීම (V වන උපලේඛනය 1(g)-(h))</h2>
        <ul>
            <li><strong>FitSMS (app.fitsms.lk):</strong> SMS දැනුම්දීම් සක්‍රීය කර ඇති විට දුරකථන අංකය සහ ගනුදෙනු SMS පණිවුඩය යවනු ලැබේ.</li>
            <li><strong>වෙබ් හොස්ටින් සහ උපස්ථ (Backup) සේවා සපයන්නා:</strong> පද්ධති දත්ත ගබඩා කරයි. <em>[ශ්‍රී ලංකාවෙන් පිටත සත්කාරකත්වය සපයන්නේ නම්, රට සහ 26 වන වගන්තියේ ආරක්ෂක පදනම මෙහි සඳහන් කරන්න.]</em></li>
            <li>ඔබගේ පුද්ගලික දත්ත කිසිදු දැන්වීම් ජාලයකට විකුණනු හෝ බෙදාගනු නොලැබේ.</li>
        </ul>

        <h2>6. දත්ත රඳවා තබා ගැනීමේ කාලය (V වන උපලේඛනය 1(i))</h2>
        <p>මූල්‍ය, ඉන්වොයිස් සහ ගෙවීම් වාර්තා ශ්‍රී ලංකාවේ නීතිමය බදු/ගිණුම්කරණ කාල සීමාව සඳහා තබා ගැනේ. අක්‍රිය පාරිභෝගික දත්ත, SMS ලොග් සහ විගණන ලොග් අවශ්‍ය මෙහෙයුම් කාලයෙන් පසු ආරක්ෂිතව මකා දැමීම හෝ නිර්නාමික කිරීම සිදු කෙරේ.</p>

        <h2>7. 2022 අංක 9 දරන පුද්ගලික දත්ත ආරක්ෂණ පනත යටතේ ඔබගේ අයිතිවාසිකම්</h2>
        <ul>
            <li><strong>ප්‍රවේශ වීමේ අයිතිය (13 වන වගන්තිය):</strong> ඔබගේ පුද්ගලික දත්ත පිටපතක් ලිඛිතව ඉල්ලා සිටිය හැක.</li>
            <li><strong>කැමැත්ත ඉවත් කර ගැනීම සහ විරෝධය පෑම (14 වන වගන්තිය):</strong> SMS/ප්‍රවර්ධන කැමැත්ත ඕනෑම අවස්ථාවක ඉවත් කර ගත හැක.</li>
            <li><strong>නිවැරදි කිරීමේ අයිතිය (15 වන වගන්තිය):</strong> වැරදි හෝ අසම්පූර්ණ දත්ත නිවැරදි කරන ලෙස ඉල්ලා සිටිය හැක.</li>
            <li><strong>මකා දැමීමේ අයිතිය (16 වන වගන්තිය):</strong> නීතිමය පදනමක් නොමැති විට හෝ කැමැත්ත ඉවත් කළ විට දත්ත මකා දැමීමට/නිර්නාමික කිරීමට ඉල්ලා සිටිය හැක.</li>
            <li><strong>ස්වයංක්‍රීය තීරණ (18 වන වගන්තිය):</strong> ඔබගේ අයිතිවාසිකම්වලට බලපාන ස්වයංක්‍රීය තීරණ අපි නොගනිමු.</li>
            <li><strong>පිළිතුරු කාලය (17 වන වගන්තිය):</strong> ලිඛිත ඉල්ලීම් සඳහා <strong>වැඩ කරන දින 21 ක්</strong> ඇතුළත ලිඛිතව පිළිතුරු ලබා දෙනු ලැබේ.</li>
            <li><strong>අභියාචනා / පැමිණිලි කිරීමේ අයිතිය (19 වන වගන්තිය):</strong> අපගේ ප්‍රතිචාරය පිළිබඳව සෑහීමකට පත් නොවන්නේ නම්, <strong>ශ්‍රී ලංකා දත්ත ආරක්ෂණ අධිකාරිය</strong> වෙත අභියාචනයක් හෝ පැමිණිල්ලක් ඉදිරිපත් කළ හැක.</li>
        </ul>
    </div>

    <div class="note">
        <strong>Back to Application:</strong> <a href="{{ route('login') }}">Sign In / පිවිසෙන්න</a>
    </div>
</div>
<script>
function showLang(code, btn) {
    document.querySelectorAll('.panel').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    document.getElementById('lang-' + code).classList.add('active');
    btn.classList.add('active');
}
</script>
</body>
</html>
