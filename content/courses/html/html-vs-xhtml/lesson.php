<h2>Understand the topic</h2>
<p>HTML and XHTML have different parsing rules. Normal text/html documents use the HTML parser, which can recover from many syntax errors. XHTML uses XML syntax and, when served as XML, requires well-formed markup with stricter handling of errors. Writing a slash on an HTML void element does not switch the document to XML parsing.</p>
<h2>Worked example</h2>
<pre><code>&lt;!-- HTML syntax --&gt;
&lt;input type=&quot;text&quot; required&gt;
&lt;br&gt;

&lt;!-- XML-style syntax --&gt;
&lt;input type=&quot;text&quot; required=&quot;required&quot; /&gt;
&lt;br /&gt;</code></pre>
<p>The response media type determines how the browser parses a document. Modern HTML authoring normally uses text/html with the short doctype.</p>
<h2>Practice</h2>
<p>Explain whether &lt;br /&gt; in a text/html document makes it XHTML.</p>
<details><summary>Show a suggested answer</summary><pre><code>No. The document is still parsed as HTML. XML-style spelling alone does not change its media type or parser.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not rely on HTML error recovery when serving an actual XML document. A well-formedness error can prevent rendering.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
