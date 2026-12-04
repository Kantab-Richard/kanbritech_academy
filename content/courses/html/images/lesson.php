<h2>Understand the topic</h2>
<p>The img element embeds an image. src supplies the resource URL and alt supplies a text alternative based on the image purpose. Informative images need a useful description; purely decorative images usually use alt=&quot;&quot;. Explicit width and height reserve space and reduce layout movement. Use CSS to keep images within narrow containers.</p>
<h2>Worked example</h2>
<pre><code>&lt;figure&gt;
  &lt;img src=&quot;/assets/icons/kanbritech_favicon.png&quot; alt=&quot;Kanbritech Academy emblem&quot; width=&quot;96&quot; height=&quot;96&quot;&gt;
  &lt;figcaption&gt;The academy emblem.&lt;/figcaption&gt;
&lt;/figure&gt;</code></pre>
<p>This example uses an existing local image. The caption is visible to everyone; the alternative text communicates what the image represents if it cannot be seen.</p>
<h2>Practice</h2>
<p>Write markup for a decorative border image and explain its alternative text.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;img src=&quot;border.png&quot; alt=&quot;&quot; width=&quot;600&quot; height=&quot;20&quot;&gt;
An empty alternative avoids announcing a decoration as meaningful content.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not repeat &quot;image of&quot; unnecessarily or omit alt. A missing attribute and an intentionally empty alternative are different.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
