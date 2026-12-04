<h2>Understand the topic</h2>
<p>Comments are notes in source code that are not rendered as ordinary page text. They can explain a non-obvious section or temporarily disable a small fragment during editing. Comments remain available in downloaded source, so they are not a place for passwords, personal information, or private plans. Keep useful comments brief and current.</p>
<h2>Worked example</h2>
<pre><code>&lt;!-- Opening times are updated each term. --&gt;
&lt;p&gt;Open Monday to Friday.&lt;/p&gt;</code></pre>
<p>The browser renders the paragraph but does not display the comment. Inspecting the source still reveals both.</p>
<h2>Practice</h2>
<p>Add a comment explaining who updates a contact address.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;!-- The reception team maintains this address. --&gt;
&lt;p&gt;Contact: hello@example.com&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not nest HTML comments. A comment containing another comment opener or closer can end in an unexpected place.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
