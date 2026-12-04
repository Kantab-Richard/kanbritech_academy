<h2>Understand the topic</h2>
<p>Emoji are Unicode characters that browsers render using available fonts or system artwork. Their appearance varies across devices, and some emoji consist of several code points. Decorative emoji can be hidden from assistive technology when nearby text already communicates the meaning. Meaningful emoji need an accessible description so their intended use is understandable.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;&lt;span aria-hidden=&quot;true&quot;&gt;&amp;#127881;&lt;/span&gt; Registration complete.&lt;/p&gt;
&lt;p&gt;&lt;span role=&quot;img&quot; aria-label=&quot;Celebration&quot;&gt;&amp;#127881;&lt;/span&gt;&lt;/p&gt;</code></pre>
<p>The first emoji is decorative because the sentence states the result. The standalone emoji receives a text alternative through aria-label.</p>
<h2>Practice</h2>
<p>Add a decorative celebration emoji before the words Course completed.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;&lt;span aria-hidden=&quot;true&quot;&gt;&amp;#127881;&lt;/span&gt; Course completed.&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use emoji as the sole label for an unfamiliar action. Different systems and users may interpret the artwork differently.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
