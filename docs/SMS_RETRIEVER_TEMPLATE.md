# SMS Retriever Template Specification

CashBook One utilizes the **Google Play Services SMS Retriever API** on Android to automatically detect and auto-fill the 6-digit verification code without requiring broad, sensitive SMS permissions (`READ_SMS`, `RECEIVE_SMS`, or `SEND_SMS`).

## SMS Message Format Requirements

To ensure the Android SMS Retriever API can read and deliver the verification SMS to CashBook One, outgoing SMS messages sent by the backend / SMS Gateway **must** adhere strictly to the Google Play SMS Retriever specification:

1. **Prefix:** The SMS must start with `<#>` (or include `<#>`).
2. **Body:** A concise message containing the 6-digit verification OTP.
3. **Length:** Under 140 bytes total.
4. **App Hash:** The SMS message **must terminate** with the unique 11-character base-64 app hash string generated from CashBook One's application package name (`com.barakwebsoft.cashbookone`) and the release/debug signing certificate.

### Recommended SMS Template

```text
<#> Your CashBook One verification code is {OTP}. Valid for 5 minutes. Do not share.
{APP_HASH}
```

### Example Outgoing SMS

```text
<#> Your CashBook One verification code is 849201. Valid for 5 minutes. Do not share.
v1k9PzLm4Qo
```

*(Note: Replace `{APP_HASH}` with the actual 11-character app hash string produced by `com.barakwebsoft.cashbookone.core.common.sms.SmsAppHashHelper` for your keystore).*

## Computing App Hash

The Android app provides a helper utility:
`com.barakwebsoft.cashbookone.core.common.sms.SmsAppHashHelper`

You can retrieve the hash at runtime during development or via keytool:
```bash
keytool -exportcert -alias <KEY_ALIAS> -keystore <KEYSTORE_FILE> | xxd -p | tr -d " \n"
```
Or run the helper utility to log the exact 11-character signature hash string for debug and release builds.
