document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");
  const registerForm = document.getElementById("registerForm");
  const message = document.getElementById("authMessage");
  const ACCOUNTS_KEY = "petcareMockupAccounts";
  const CURRENT_KEY = "petcareMockupCurrentUser";
  const LEGACY_CURRENT_KEY = "petcareCurrentUser";

  const normalizeEmail = value => String(value || "").trim().toLowerCase();
  function readArray(key) {
    try { const value = JSON.parse(localStorage.getItem(key) || "[]"); return Array.isArray(value) ? value : []; }
    catch { return []; }
  }
  function getAccounts() {
    const primary = readArray(ACCOUNTS_KEY);
    const legacy = readArray("petcareAccounts");
    const merged = [];
    const byEmail = new Set();
    // Canonical accounts win; old accounts are imported only if their email is absent.
    [...primary, ...legacy].forEach(raw => {
      if (!raw || !raw.email) return;
      const email = normalizeEmail(raw.email);
      if (!email || byEmail.has(email)) return;
      byEmail.add(email);
      merged.push({ ...raw, id: raw.id || `user-${email}`, email });
    });
    saveAccounts(merged);
    return merged;
  }
  function saveAccounts(accounts) {
    localStorage.setItem(ACCOUNTS_KEY, JSON.stringify(accounts));
    // Keep the older key synchronized for any legacy page still using it.
    localStorage.setItem("petcareAccounts", JSON.stringify(accounts));
  }
  function showMessage(text, type = "error") {
    if (!message) return;
    message.textContent = text;
    message.className = `auth-message ${type}`;
    message.style.display = "block";
  }
  document.querySelectorAll("[data-password]").forEach(button => {
    button.addEventListener("click", () => {
      const input = document.getElementById(button.dataset.password);
      if (!input) return;
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      button.textContent = show ? "Hide" : "Show";
    });
  });

  // After registration, prefill the exact newly registered email on login.
  if (loginForm) {
    const lastEmail = sessionStorage.getItem("petcareLastRegisteredEmail");
    const emailInput = document.getElementById("loginEmail");
    if (lastEmail && emailInput) {
      emailInput.value = lastEmail;
      document.getElementById("loginPassword")?.focus();
    }
  }

  if (registerForm) {
    registerForm.addEventListener("submit", event => {
      event.preventDefault();
      const name = document.getElementById("registerName").value.trim();
      const email = normalizeEmail(document.getElementById("registerEmail").value);
      const password = document.getElementById("registerPassword").value;
      const confirmPassword = document.getElementById("confirmPassword").value;
      if (!name) return showMessage("Please enter your full name.");
      if (password.length < 8) return showMessage("Password must be at least 8 characters.");
      if (password !== confirmPassword) return showMessage("Passwords do not match.");
      const accounts = getAccounts();
      // This is a mockup: allow registering again with the same email during testing.
      // Replace that email's record so the latest registered name/password are authoritative.
      const existingIndex = accounts.findIndex(account => normalizeEmail(account.email) === email);
      const existingAccount = existingIndex >= 0 ? accounts[existingIndex] : null;
      const newAccount = {
        id: existingAccount?.id || `user-${Date.now()}-${Math.random().toString(36).slice(2,7)}`,
        name,
        email,
        password
      };
      if (existingIndex >= 0) accounts[existingIndex] = newAccount;
      else accounts.push(newAccount);
      saveAccounts(accounts);

      // Remove old active sessions so Home cannot keep displaying a previous account.
      localStorage.removeItem(CURRENT_KEY);
      localStorage.removeItem(LEGACY_CURRENT_KEY);
      sessionStorage.setItem("petcareLastRegisteredEmail", email);
      showMessage("Account saved! Login using this email and password.", "success");
      registerForm.reset();
      setTimeout(() => { window.location.href = "login.html"; }, 700);
    });
  }

  if (loginForm) {
    loginForm.addEventListener("submit", event => {
      event.preventDefault();
      const email = normalizeEmail(document.getElementById("loginEmail").value);
      const password = document.getElementById("loginPassword").value;
      const accounts = getAccounts();
      const account = accounts.find(item => normalizeEmail(item.email) === email);
      if (!account) return showMessage("Email is not registered. Please create an account.");
      if (account.password !== password) return showMessage("Incorrect password. Please try again.");

      const currentUser = { id: account.id || `user-${email}`, name: String(account.name || "").trim(), email: normalizeEmail(account.email) };
      // Set both keys for compatibility, but Home always reads the canonical mockup key first.
      localStorage.setItem(CURRENT_KEY, JSON.stringify(currentUser));
      localStorage.setItem(LEGACY_CURRENT_KEY, JSON.stringify(currentUser));
      sessionStorage.removeItem("petcareLastRegisteredEmail");
      showMessage(`Welcome back, ${account.name}! Opening Home...`, "success");
      setTimeout(() => { window.location.href = "home.html"; }, 350);
    });
  }
});
