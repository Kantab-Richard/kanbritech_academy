<h2>Understand the topic</h2>
<p>An iframe embeds a separate browsing context. It can show another document, a map, or a controlled example. Supply a descriptive title and consider whether the embed is necessary. sandbox restricts capabilities, while allow grants selected policy-controlled features. Other sites can block framing, and cross-origin documents generally cannot be read directly by the parent page.</p>
<h2>Worked example</h2>
<pre><code>&lt;iframe title=&quot;Example welcome message&quot; srcdoc=&quot;&lt;h1&gt;Welcome&lt;/h1&gt;&lt;p&gt;This is a separate document.&lt;/p&gt;&quot; sandbox style=&quot;width: 100%; border: 1px solid #64748b;&quot;&gt;&lt;/iframe&gt;</code></pre>
<p>srcdoc provides the embedded document directly. An empty sandbox attribute applies restrictions without granting script execution.</p>
<h2>Practice</h2>
<p>Write an iframe for help.html with a descriptive title and a sandbox.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;iframe src=&quot;help.html&quot; title=&quot;Registration help&quot; sandbox&gt;&lt;/iframe&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not embed every lesson merely to display text. Direct HTML is easier to style, navigate, and make accessible.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
