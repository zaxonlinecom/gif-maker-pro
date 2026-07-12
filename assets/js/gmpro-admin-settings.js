(() => {
  "use strict";

  const initializeSettingsPage = () => {
    const accessMode = document.getElementById("gmpro_access_mode");

    if (!accessMode) {
      return;
    }

    const loggedInLimitRows = document.querySelectorAll(
      ".gmpro-daily-limit-logged-in",
    );

    const visitorLimitRows = document.querySelectorAll(
      ".gmpro-daily-limit-visitors",
    );

    const toggleDailyLimitSettings = () => {
      const mode = accessMode.value || "both";

      const showLoggedIn = mode === "both" || mode === "logged_in";

      const showVisitors = mode === "both" || mode === "visitors";

      loggedInLimitRows.forEach((row) => {
        row.hidden = !showLoggedIn;
      });

      visitorLimitRows.forEach((row) => {
        row.hidden = !showVisitors;
      });
    };

    accessMode.addEventListener("change", toggleDailyLimitSettings);

    toggleDailyLimitSettings();
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeSettingsPage, {
      once: true,
    });
  } else {
    initializeSettingsPage();
  }
})();
