<h2>Understand the topic</h2>
<p>Tables can use automatic sizing based on their content or CSS widths constrained by their container. A percentage width follows the available space. Wide datasets may need horizontal scrolling on small screens rather than squeezed text. Keep the table semantics and make the scroll region usable with a keyboard when it can overflow.</p>
<h2>Worked example</h2>
<pre><code>&lt;div tabindex=&quot;0&quot; role=&quot;region&quot; aria-label=&quot;Workshop places&quot; style=&quot;overflow-x: auto;&quot;&gt;
&lt;table style=&quot;width: 100%; min-width: 20rem;&quot;&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;HTML&lt;/td&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;
&lt;/div&gt;</code></pre>
<p>The wrapper can scroll if the table exceeds its available width. A minimum width is useful only when the data really requires it.</p>
<h2>Practice</h2>
<p>Make a table fill its container without giving the page a fixed pixel width.</p>
<details><summary>Show a suggested answer</summary><pre><code>table { width: 100%; }
.table-wrapper { overflow-x: auto; }</code></pre></details>
<h2>Common mistake</h2>
<p>A fixed wide table can force the entire mobile page to scroll sideways. Constrain overflow around the table.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
