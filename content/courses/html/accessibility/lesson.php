<h2>Understand the topic</h2>
<p>Accessible HTML helps people use content with different devices, abilities, and interaction methods. Begin with native elements, logical headings, labelled controls, descriptive links, useful alternatives, and visible focus. Check keyboard navigation, text zoom, and contrast. Automated checks catch some issues but cannot determine whether every label or image description accurately communicates its purpose.</p>
<h2>Worked example</h2>
<pre><code>&lt;a href=&quot;#main&quot;&gt;Skip to main content&lt;/a&gt;
&lt;nav aria-label=&quot;Main&quot;&gt;&lt;a href=&quot;#contact&quot;&gt;Contact&lt;/a&gt;&lt;/nav&gt;
&lt;main id=&quot;main&quot;&gt;&lt;h1&gt;Workshop registration&lt;/h1&gt;&lt;section id=&quot;contact&quot;&gt;&lt;h2&gt;Your details&lt;/h2&gt;&lt;label for=&quot;access-email&quot;&gt;Email&lt;/label&gt;&lt;input id=&quot;access-email&quot; name=&quot;email&quot; type=&quot;email&quot; autocomplete=&quot;email&quot; aria-describedby=&quot;privacy&quot;&gt;&lt;p id=&quot;privacy&quot;&gt;Used only for workshop messages.&lt;/p&gt;&lt;/section&gt;&lt;/main&gt;</code></pre>
<p>The skip link bypasses repeated navigation. The label names the field, and aria-describedby connects additional explanatory text without replacing the name.</p>
<h2>Practice</h2>
<p>Navigate your project using Tab, Shift+Tab, Enter, and Space. Check that every action is reachable and the focus is visible.</p>
<details><summary>Show a suggested answer</summary><pre><code>Use links for navigation, buttons for actions, labels for controls, and native disclosure elements where suitable. Fix unreachable actions and unclear names, then retest.</code></pre></details>
<h2>Common mistake</h2>
<p>ARIA is not a substitute for correct HTML or keyboard behavior. Start with native semantics.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
