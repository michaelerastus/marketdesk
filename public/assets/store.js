"use strict";
let busy = false;
const error = document.getElementById("navigation-error");

function setError(message) {
    error.textContent = message;
    error.hidden = !message;
}

document.addEventListener("submit", async event => {
    const form = event.target.closest("form[data-ajax]");
    if (!form || event.defaultPrevented) return;
    event.preventDefault();
    if (busy) return;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
    const submitter = event.submitter;
    const body = new FormData(form, submitter || undefined);
    busy = true;
    const buttons = Array.from(form.querySelectorAll("button"));
    const original = submitter?.textContent;
    buttons.forEach(b => b.disabled = true);
    if (submitter) {
        submitter.textContent = "Processing…";
        submitter.setAttribute("aria-busy", "true");
    }
    setError("");
    try {
        const response = await fetch(form.action, {
            method: "POST", body, credentials: "same-origin",
            headers: {"Accept": "text/html"}, redirect: "follow",
            signal: AbortSignal.timeout(35000)
        });
        if (!response.ok) throw Error(response.status===419 ? "Your session expired. Refresh the page before continuing." : "The request could not be confirmed. Refresh your order history before retrying.");
        const page = new DOMParser().parseFromString(await response.text(), "text/html");
        const next = page.querySelector("#main"), header = page.querySelector(".site-head");
        if (!next || !header) throw Error("Refresh your order history to see the result.");
        document.querySelector("#main").replaceWith(next);
        document.querySelector(".site-head").replaceWith(header);
        document.title = page.title;
        if (response.url !== location.href) history.pushState(null, "", response.url);
        window.scrollTo(0,0);
        document.querySelector("#main").focus({preventScroll:true});
    } catch (e) {
        setError(e.message || "Check your order history before retrying.");
    } finally {
        busy = false;
        for (const button of buttons) button.disabled = false;
        if (submitter && original !== undefined) {
            submitter.textContent = original;
            submitter.removeAttribute("aria-busy");
        }
    }
});
window.addEventListener("popstate",()=>location.reload());
