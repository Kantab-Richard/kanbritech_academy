<h2>Understand the topic</h2>
<p>CSS can improve a table through restrained striping, readable alignment, and clear headers. Use structural selectors such as tbody tr:nth-child(even) so header rows do not shift the pattern. Right-align comparable numeric values when helpful. Preserve legible contrast and never make hover the only way to discover essential information.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;tbody tr:nth-child(even) { background: #e0f2fe; } td { text-align: right; } th { text-align: left; }&lt;/style&gt;&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;thead&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;/thead&gt;&lt;tbody&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;HTML&lt;/th&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;CSS&lt;/th&gt;&lt;td&gt;8&lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt;&lt;/table&gt;</code></pre>
<p>Striping helps follow a row across columns. Numeric values are aligned separately from labels to make comparison easier.</p>
<h2>Practice</h2>
<p>Apply a pale background to alternate body rows only.</p>
<details><summary>Show a suggested answer</summary><pre><code>tbody tr:nth-child(even) { background-color: #f0fdf4; }</code></pre></details>
<h2>Common mistake</h2>
<p>Do not target every tr with a stripe selector if you intend the pattern to apply only to the body.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
