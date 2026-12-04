<h2>Understand the topic</h2>
<p>Elements have default display behavior, commonly block or inline, but CSS can change that behavior. A block box typically begins on a new line and uses available width; inline content participates in a line of text. Display behavior is different from HTML content rules. Making a div display inline does not make it valid inside a paragraph.</p>
<h2>Worked example</h2>
<pre><code>&lt;div style=&quot;border: 1px solid #64748b;&quot;&gt;A block container&lt;/div&gt;
&lt;p&gt;A sentence with &lt;span style=&quot;background: #fef08a;&quot;&gt;an inline highlight&lt;/span&gt; inside it.&lt;/p&gt;</code></pre>
<p>The div groups a block of content. The span marks a portion of text without adding a new paragraph or semantic role.</p>
<h2>Practice</h2>
<p>Highlight only a person name inside a paragraph using span and a class.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;Welcome, &lt;span class=&quot;person-name&quot;&gt;Kojo&lt;/span&gt;.&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not confuse CSS display with meaning. Choose the correct element and valid nesting before adjusting layout.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
