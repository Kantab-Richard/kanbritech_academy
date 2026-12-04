<h2>Understand the topic</h2>
<p>The picture element offers alternative image sources while retaining a required img fallback. A source can depend on media conditions or file type. This supports art direction, such as a tighter crop on a small screen, and alternative formats. The img supplies the alternative text and is the element that actually displays the chosen image.</p>
<h2>Worked example</h2>
<pre><code>&lt;picture&gt;
  &lt;source media=&quot;(min-width: 900px)&quot; srcset=&quot;/assets/icons/kanbritech_favicon.png&quot;&gt;
  &lt;img src=&quot;/assets/icons/kanbritech_favicon.png&quot; alt=&quot;Kanbritech Academy emblem&quot; width=&quot;96&quot; height=&quot;96&quot;&gt;
&lt;/picture&gt;</code></pre>
<p>Both sources intentionally use the available local asset. In your project, replace the source with a real wide version to see art direction. Sources are considered in order.</p>
<h2>Practice</h2>
<p>Write a picture using wide.jpg above 800 pixels and narrow.jpg as the fallback.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;picture&gt;
  &lt;source media=&quot;(min-width: 800px)&quot; srcset=&quot;wide.jpg&quot;&gt;
  &lt;img src=&quot;narrow.jpg&quot; alt=&quot;Learners working together&quot;&gt;
&lt;/picture&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not omit the img fallback or place alt only on source. A source does not replace the image element.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
