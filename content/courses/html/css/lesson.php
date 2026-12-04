<h2>Understand the topic</h2>
<p>CSS rules select elements and give them visual properties. You can place rules in a style element in head or in a separate stylesheet linked with link. External stylesheets keep shared design in one place. A class is a reusable hook for styling. Keep selectors clear and avoid depending on a deeply nested document structure.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;
.notice { border-left: 4px solid #15803d; padding: 1rem; background: #f0fdf4; }
&lt;/style&gt;
&lt;p class=&quot;notice&quot;&gt;New lessons are available.&lt;/p&gt;</code></pre>
<p>The .notice selector matches elements with class=&quot;notice&quot;. In a larger project, move the rule into styles.css and link it using &lt;link rel=&quot;stylesheet&quot; href=&quot;styles.css&quot;&gt;.</p>
<h2>Practice</h2>
<p>Create a reusable class for two announcement paragraphs.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;style&gt;.announcement { padding: 1rem; border: 1px solid #64748b; }&lt;/style&gt;
&lt;p class=&quot;announcement&quot;&gt;The library is open.&lt;/p&gt;
&lt;p class=&quot;announcement&quot;&gt;Saturday workshop starts at ten.&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>A path in href must point to a real stylesheet. Check the Network panel if styling does not load.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
