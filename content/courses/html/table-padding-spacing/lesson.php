<h2>Understand the topic</h2>
<p>Cell padding is the space between cell content and its border. Border spacing is the space between separate cell borders. These solve different problems. border-spacing applies when borders are separate; collapsed borders do not retain that gap. Adequate padding improves scanning, while excessive spacing can make related values feel disconnected.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;table { border-collapse: separate; border-spacing: 6px; } th, td { padding: 12px; }&lt;/style&gt;&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;thead&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;/thead&gt;&lt;tbody&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;HTML&lt;/th&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;CSS&lt;/th&gt;&lt;td&gt;8&lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt;&lt;/table&gt;</code></pre>
<p>Padding makes each cell roomier. Separate borders allow the six-pixel gap between cells to be visible.</p>
<h2>Practice</h2>
<p>Write CSS for eight pixels of cell padding with no gap between shared borders.</p>
<details><summary>Show a suggested answer</summary><pre><code>table { border-collapse: collapse; }
th, td { padding: 8px; }</code></pre></details>
<h2>Common mistake</h2>
<p>Do not confuse padding with border-spacing. Changing one does not necessarily change the other.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
