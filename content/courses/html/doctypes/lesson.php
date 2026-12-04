<h2>Understand the topic</h2>
<p>The short HTML doctype is a declaration placed before the root element. It tells browsers to use standards mode rather than legacy quirks behavior. It is not an HTML element and does not wrap content. Older HTML versions used longer declarations, but modern HTML authoring normally uses the short form. The doctype does not perform markup validation.</p>
<h2>Worked example</h2>
<pre><code>&lt;!doctype html&gt;
&lt;html lang=&quot;en&quot;&gt;
&lt;head&gt;&lt;meta charset=&quot;utf-8&quot;&gt;&lt;title&gt;Standards mode&lt;/title&gt;&lt;/head&gt;
&lt;body&gt;&lt;h1&gt;A modern HTML document&lt;/h1&gt;&lt;/body&gt;
&lt;/html&gt;</code></pre>
<p>In developer tools, document.compatMode is normally CSS1Compat in standards mode. That name does not mean the page uses an obsolete CSS version.</p>
<h2>Practice</h2>
<p>Write the doctype used for a modern HTML document.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;!doctype html&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not copy a complex legacy declaration without a reason or mistake the doctype for a tag requiring an end tag.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
