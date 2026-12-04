document.addEventListener("DOMContentLoaded", () => {
  const toggleButtons = document.querySelectorAll("[data-toggle-password]");
  const authForm = document.querySelector("[data-auth-form]");
  const authMessage = document.querySelector("[data-auth-message]");
  const socialPlaceholders = document.querySelectorAll("[data-social-placeholder]");

  const setMessage = (type, message) => {
    if (!authMessage) {
      return;
    }

    authMessage.hidden = false;
    authMessage.className = `auth-message auth-message-${type}`;
    authMessage.textContent = message;
  };

  toggleButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const inputId = button.getAttribute("data-toggle-password");
      const input = document.getElementById(inputId);

      if (!input) {
        return;
      }

      const nextType = input.type === "password" ? "text" : "password";
      input.type = nextType;
      button.textContent = nextType === "password" ? "○" : "●";
    });
  });

  socialPlaceholders.forEach((link) => {
    link.addEventListener("click", (event) => {
      event.preventDefault();
      setMessage("info", "That social sign-in provider is not connected yet.");
    });
  });

  if (!authForm) {
    return;
  }

  authForm.addEventListener("submit", async (event) => {
    event.preventDefault();

    const submitButton = authForm.querySelector("[data-auth-submit]");
    const originalLabel = submitButton ? submitButton.textContent : "";
    const formData = new FormData(authForm);

    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = "Please wait...";
    }

    if (authMessage) {
      authMessage.hidden = true;
      authMessage.textContent = "";
    }

    try {
      const response = await fetch(authForm.action, {
        method: "POST",
        body: formData,
        headers: {
          Accept: "application/json",
        },
      });

      const result = await response.json();

      if (!response.ok || !result.success) {
        setMessage("error", result.message || "Something went wrong.");
        return;
      }

      setMessage("success", result.message || "Success.");

      if (result.redirect) {
        window.setTimeout(() => {
          window.location.href = result.redirect;
        }, 700);
      }
    } catch (error) {
      setMessage("error", "Unable to reach the server right now. Please try again.");
    } finally {
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.textContent = originalLabel;
      }
    }
  });
});
