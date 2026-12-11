# Timekeeping

Time entry timestamps use the application timezone consistently for input, storage and reports. The default is UTC. Set APP_TIMEZONE before entering data (for example Asia/Kuala_Lumpur), then clear the configuration cache.

Existing timestamps are timezone-less. Changing APP_TIMEZONE does not convert historical records; keep the original timezone or explicitly migrate timestamps before switching. Report dates are inclusive calendar dates in this timezone.
