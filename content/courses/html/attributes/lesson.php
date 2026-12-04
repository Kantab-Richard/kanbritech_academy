<h2>Understand the topic</h2>
<p>Attributes provide extra information or settings on an opening tag. Some contain values, such as href, lang, and title. Boolean attributes represent on/off states through their presence, such as disabled or required. Global attributes are available on most elements; other attributes only apply to particular elements. Quote values to make spaces and special characters unambiguous.</p>
<h2>Worked example</h2>
<pre><code>&lt;a href=&quot;https://example.com&quot; title=&quot;Visit the example site&quot;&gt;Example site&lt;/a&gt;
&lt;button type=&quot;button&quot; disabled&gt;Registration closed&lt;/button&gt;</code></pre>
<p>href determines the link destination. type describes button behavior. disabled is a boolean attribute: disabled=&quot;false&quot; would still disable the button because the attribute is present.</p>
<h2>Practice</h2>
<p>Create an email input that must be filled in and give it a label.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;label for=&quot;email&quot;&gt;Email&lt;/label&gt;
&lt;input id=&quot;email&quot; name=&quot;email&quot; type=&quot;email&quot; required&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>An attribute is not a CSS property. For example, color usually belongs in a stylesheet rather than as an invented attribute on a paragraph.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
