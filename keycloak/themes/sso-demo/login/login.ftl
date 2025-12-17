<#import "template.ftl" as layout>
<@layout.registrationLayout displayInfo=false; section>
  <#if section = "header">
    <div class="sso-header">
      <div class="sso-brand">Login</div>
      <div class="sso-subtitle">Continue via SSO</div>
    </div>
  <#elseif section = "form">
    <div class="sso-card">
      <div class="sso-card-title">${msg("loginAccountTitle")}</div>

      <#if message?has_content>
        <div class="sso-alert sso-alert-${message.type}">
          ${kcSanitize(message.summary)?no_esc}
        </div>
      </#if>

      <form id="kc-form-login" class="sso-form" action="${url.loginAction}" method="post">
        <div class="sso-field">
          <label for="username" class="sso-label">${msg("username")}</label>
          <input id="username" name="username" class="sso-input" value="${(login.username!'')}" type="text" autofocus autocomplete="username" />
        </div>

        <div class="sso-field">
          <label for="password" class="sso-label">${msg("password")}</label>
          <input id="password" name="password" class="sso-input" type="password" autocomplete="current-password" />
        </div>

        <#if realm.rememberMe && !usernameHidden??>
          <label class="sso-checkbox">
            <input id="rememberMe" name="rememberMe" type="checkbox" <#if login.rememberMe??>checked</#if> />
            <span>${msg("rememberMe")}</span>
          </label>
        </#if>

        <button class="sso-button" type="submit">${msg("doLogIn")}</button>
      </form>

      <div class="sso-hint">Test user: <code>demo</code> / <code>demo</code></div>
    </div>
  </#if>
</@layout.registrationLayout>


