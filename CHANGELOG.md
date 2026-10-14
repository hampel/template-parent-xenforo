# CHANGELOG

## 1.0.3 (2026-10-14)

- now requires XenForo 2.2.0 or later; earlier releases declared no XenForo version
- declare that the add-on has no secret settings, through the `hampel_admin_api_redaction` code
  event, for add-ons that report a forum's configuration with secrets removed

## 1.0.2 (2025-12-12)

- run `enqueuePostUpgradeCleanUp()` during upgrades if we're running XF2.3+

## 1.0.1 (2024-12-28)

- handle expanded class notation introduced in XF 2.3

## 1.0.0 (2020-10-07)

- initial working version
