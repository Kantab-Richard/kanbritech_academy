<h2>Understand the topic</h2>
<p>The class attribute assigns one or more reusable tokens to an element. CSS class selectors begin with a dot. Several elements can share a class, and an element can have several classes separated by spaces. Use names that describe a role or purpose, so the name still makes sense when the visual design changes.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;.notice { padding: 1rem; border-left: 4px solid #15803d; } .urgent { font-weight: bold; }&lt;/style&gt;
&lt;p class=&quot;notice&quot;&gt;New course published.&lt;/p&gt;
&lt;p class=&quot;notice urgent&quot;&gt;Applications close today.&lt;/p&gt;</code></pre>
<p>Both paragraphs match .notice. The second also matches .urgent. Class tokens are separated by whitespace, not commas.</p>
<h2>Practice</h2>
<p>Give a paragraph both notice and featured classes.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p class=&quot;notice featured&quot;&gt;Featured workshop&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>class=&quot;notice,featured&quot; defines one token containing a comma rather than two classes. Use spaces between class names.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
