# 5. Legal pages

- **Priority:** High. Required before the site collects any data.
- **Who acts:** Claude fills in the templates; the user provides the facts, reviews and publishes.
- **Done when:** both pages are published and linked in the footer.

The templates are in `templates/legal/`. Translate them to the site's language, fill in the brackets and **do not invent data**: if the address or VAT number is missing, leave that line out and note it as pending.

1. **Privacy policy.** WordPress creates a draft. Replace it with the template (slug `privacy-policy`, or its translation) and select it in Settings > Privacy.
2. **Legal notice.** New page, slug `legal-notice` or its translation. Link it from the footer (in this theme, from the Customizer).
3. **Cookies.** If the site only uses essential cookies, saying so in the policy is enough. Analytics or advertising need a consent banner.
4. **Country.** The templates assume a business in Ireland (authority: Data Protection Commission). For Spain, the authority is the AEPD and the legal notice must follow the LSSI.
5. **Terms of use.** Phase 10 creates a draft that explains what AI systems may do with the content. It must match `Content-Signal` in `robots.txt`.
6. **Review.** The templates are a starting point: recommend that a professional reviews them.
