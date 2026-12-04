<h2>Understand the topic</h2>
<p>Older web pages relied on browser plug-ins for video, animations, and embedded applications. Technologies such as Flash are obsolete in modern browsers. Use native HTML media, SVG, Canvas, or JavaScript where appropriate. object and embed can still represent certain external resources, but their availability and accessibility depend on the browser and resource type.</p>
<h2>Worked example</h2>
<pre><code>&lt;object data=&quot;brochure.pdf&quot; type=&quot;application/pdf&quot; width=&quot;100%&quot; height=&quot;400&quot;&gt;
  &lt;p&gt;&lt;a href=&quot;brochure.pdf&quot;&gt;Download the brochure PDF&lt;/a&gt;&lt;/p&gt;
&lt;/object&gt;
&lt;p&gt;&lt;a href=&quot;brochure.html&quot;&gt;Read the brochure as HTML&lt;/a&gt;&lt;/p&gt;</code></pre>
<p>A PDF viewer may be available, but the HTML version is a useful alternative. Supply the actual documents; this example does not create a PDF or a viewer plug-in.</p>
<h2>Practice</h2>
<p>Name native replacements for a plug-in video player and a vector diagram.</p>
<details><summary>Show a suggested answer</summary><pre><code>Use video for native video playback and SVG for scalable vector diagrams.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not instruct learners to install Flash or another obsolete browser plug-in.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
